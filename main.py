from fastapi import FastAPI, Depends, HTTPException, status, Request
from fastapi.responses import HTMLResponse
from fastapi.templating import Jinja2Templates
from sqlalchemy.orm import Session
from passlib.context import CryptContext
from datetime import datetime, timedelta, timezone
import jwt
import os
from typing import List

import models
import schemas
from database import engine, SessionLocal

# DB 테이블 생성
models.Base.metadata.create_all(bind=engine)

app = FastAPI(title="Movie Review DB")

# 템플릿 설정
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
templates = Jinja2Templates(directory=os.path.join(BASE_DIR, "templates"))

# 비밀번호 암호화 설정
pwd_context = CryptContext(schemes=["bcrypt"], deprecated="auto")

# JWT 설정
SECRET_KEY = "your-super-secret-key-for-development-only" 
ALGORITHM = "HS256"
ACCESS_TOKEN_EXPIRE_MINUTES = 30

# --- 의존성 및 유틸리티 함수 ---

def get_db():
    db = SessionLocal()
    try:
        yield db
    finally:
        db.close()

def verify_password(plain_password, hashed_password):
    return pwd_context.verify(plain_password, hashed_password)

def get_password_hash(password):
    return pwd_context.hash(password)

def create_access_token(data: dict, expires_delta: timedelta | None = None):
    to_encode = data.copy()
    expire = datetime.now(timezone.utc) + (expires_delta or timedelta(minutes=15))
    to_encode.update({"exp": expire})
    return jwt.encode(to_encode, SECRET_KEY, algorithm=ALGORITHM)

# 로그인한 유저인지 확인하는 함수 (출입증 검사)
async def get_current_user(db: Session = Depends(get_db), request: Request = None):
    auth_header = request.headers.get("Authorization")
    credentials_exception = HTTPException(
        status_code=status.HTTP_401_UNAUTHORIZED,
        detail="Could not validate credentials",
    )
    if not auth_header or not auth_header.startswith("Bearer "):
        raise credentials_exception
    
    token = auth_header.split(" ")[1]
    try:
        payload = jwt.decode(token, SECRET_KEY, algorithms=[ALGORITHM])
        username: str = payload.get("sub")
        if username is None:
            raise credentials_exception
    except jwt.PyJWTError:
        raise credentials_exception
        
    user = db.query(models.User).filter(models.User.username == username).first()
    if user is None:
        raise credentials_exception
    return user

# --- HTML 페이지 라우트 ---

@app.get("/", response_class=HTMLResponse)
async def index_page(request: Request):
    return templates.TemplateResponse(request=request, name="index.html")

@app.get("/signup", response_class=HTMLResponse)
async def signup_page(request: Request):
    return templates.TemplateResponse(request=request, name="signup.html")

@app.get("/login", response_class=HTMLResponse)
async def login_page(request: Request):
    return templates.TemplateResponse(request=request, name="login.html")

# --- API 라우트 ---

@app.post("/api/signup", response_model=schemas.UserResponse)
def signup(user: schemas.UserCreate, db: Session = Depends(get_db)):
    db_user = db.query(models.User).filter(models.User.username == user.username).first()
    if db_user:
        raise HTTPException(status_code=400, detail="Username already registered")
    
    hashed_password = get_password_hash(user.password)
    new_user = models.User(username=user.username, password=hashed_password)
    db.add(new_user)
    db.commit()
    db.refresh(new_user)
    return new_user

@app.post("/api/login", response_model=schemas.Token)
def login(user: schemas.UserCreate, db: Session = Depends(get_db)):
    db_user = db.query(models.User).filter(models.User.username == user.username).first()
    if not db_user or not verify_password(user.password, db_user.password):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Incorrect username or password",
        )
    
    access_token = create_access_token(data={"sub": db_user.username})
    return {"access_token": access_token, "token_type": "bearer"}

# 리뷰 목록 가져오기
@app.get("/api/reviews", response_model=List[schemas.ReviewResponse])
def get_all_reviews(db: Session = Depends(get_db)):
    return db.query(models.Review).all()

# 리뷰 작성 (AI 감성 분석 포함)
@app.post("/api/reviews", response_model=schemas.ReviewResponse)
def create_review(
    review: schemas.ReviewCreate, 
    db: Session = Depends(get_db), 
    current_user: models.User = Depends(get_current_user)
):
    pos_words = ["좋", "최고", "추천", "재밌", "감동", "완벽", "굿"]
    is_positive = any(word in review.content for word in pos_words)
    sentiment = "긍정" if is_positive else "부정"

    new_review = models.Review(
        movie_title=review.movie_title,
        content=review.content,
        rating=review.rating,
        ai_sentiment_result=sentiment,
        user_id=current_user.id
    )
    db.add(new_review)
    db.commit()
    db.refresh(new_review)
    return new_review

# --- [추가] 리뷰 수정 API ---
@app.put("/api/reviews/{review_id}", response_model=schemas.ReviewResponse)
def update_review(
    review_id: int, 
    review_data: schemas.ReviewCreate, 
    db: Session = Depends(get_db), 
    current_user: models.User = Depends(get_current_user)
):
    db_review = db.query(models.Review).filter(models.Review.id == review_id).first()
    if not db_review:
        raise HTTPException(status_code=404, detail="리뷰를 찾을 수 없습니다.")
    
    # 가산점 포인트: 작성자 본인인지 확인
    if db_review.user_id != current_user.id:
        raise HTTPException(status_code=403, detail="본인의 리뷰만 수정할 수 있습니다.")

    # 수정 시에도 감성 분석 다시 실행
    pos_words = ["좋", "최고", "추천", "재밌", "감동", "완벽", "굿"]
    is_positive = any(word in review_data.content for word in pos_words)
    db_review.ai_sentiment_result = "긍정" if is_positive else "부정"

    db_review.movie_title = review_data.movie_title
    db_review.content = review_data.content
    db_review.rating = review_data.rating
    
    db.commit()
    db.refresh(db_review)
    return db_review

# --- [추가] 리뷰 삭제 API ---
@app.delete("/api/reviews/{review_id}")
def delete_review(
    review_id: int, 
    db: Session = Depends(get_db), 
    current_user: models.User = Depends(get_current_user)
):
    db_review = db.query(models.Review).filter(models.Review.id == review_id).first()
    if not db_review:
        raise HTTPException(status_code=404, detail="리뷰를 찾을 수 없습니다.")
    
    # 가산점 포인트: 작성자 본인 또는 관리자(admin)인지 확인
    if db_review.user_id != current_user.id and current_user.role != "admin":
        raise HTTPException(status_code=403, detail="삭제 권한이 없습니다.")

    db.delete(db_review)
    db.commit()
    return {"message": "Successfully deleted"}