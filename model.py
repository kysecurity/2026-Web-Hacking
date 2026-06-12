from sqlalchemy import Column, Integer, String, Text, Float, ForeignKey
from sqlalchemy.orm import relationship
from database import Base

class User(Base):
    __tablename__ = "users"

    id = Column(Integer, primary_key=True, index=True)
    username = Column(String, unique=True, index=True)  # 로그인용 ID 역할
    password = Column(String)                           # 비밀번호
    role = Column(String, default="user")               # 권한 (예: "user", "admin")

    reviews = relationship("Review", back_populates="author")

class Review(Base):
    __tablename__ = "reviews"

    id = Column(Integer, primary_key=True, index=True)
    movie_title = Column(String, index=True)            # 영화 제목
    content = Column(Text)                              # 리뷰 내용
    rating = Column(Float)                              # 평점 (예: 4.5)
    ai_sentiment_result = Column(String)                # AI 감성 분석 결과 (예: "긍정", "부정", 또는 점수)

    user_id = Column(Integer, ForeignKey("users.id"))   # 작성자 ID (외래키)
    
    author = relationship("User", back_populates="reviews")