from pydantic import BaseModel
from typing import Optional

class UserCreate(BaseModel):
    username: str
    password: str

class UserResponse(BaseModel):
    id: int
    username: str
    role: str

    class Config:
        from_attributes = True  # Pydantic v2 (orm_mode in v1)

class Token(BaseModel):
    access_token: str
    token_type: str

class ReviewCreate(BaseModel):
    movie_title: str
    content: str
    rating: float

class ReviewResponse(BaseModel):
    id: int
    movie_title: str
    content: str
    rating: float
    ai_sentiment_result: Optional[str] = None
    user_id: int

    class Config:
        from_attributes = True