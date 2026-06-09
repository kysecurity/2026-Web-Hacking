# pyrefly: ignore [missing-import]
from django.db import models
# pyrefly: ignore [missing-import]
from django.conf import settings
# pyrefly: ignore [missing-import]
from django.core.exceptions import ValidationError
import uuid
import os

def uuid_upload_path(instance, filename):
    ext = filename.split('.')[-1].lower()
    filename = f"{uuid.uuid4()}.{ext}"
    return os.path.join('uploads', filename)

def validate_library_file(value):
    ext = os.path.splitext(value.name)[1].lower()
    valid_extensions = ['.pdf', '.png', '.jpg', '.jpeg']
    if ext not in valid_extensions:
        raise ValidationError('지원하지 않는 파일 형식입니다. (허용: PDF, PNG, JPG, JPEG)')

def validate_community_image(value):
    ext = os.path.splitext(value.name)[1].lower()
    valid_extensions = ['.png', '.jpg', '.jpeg', '.gif']
    if ext not in valid_extensions:
        raise ValidationError('지원하지 않는 이미지 형식입니다. (허용: PNG, JPG, JPEG, GIF)')

class SecurityLibrary(models.Model):
    author = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.CASCADE)
    title = models.CharField(max_length=200, verbose_name="제목")
    content = models.TextField(verbose_name="내용 (가이드/매뉴얼)")
    attachment = models.FileField(upload_to=uuid_upload_path, blank=True, null=True, validators=[validate_library_file], verbose_name="첨부 파일")
    views = models.PositiveIntegerField(default=0, verbose_name="조회수")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ['-created_at']

    def __str__(self):
        return f"[Library] {self.title}"


class CommunityPost(models.Model):
    author = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.CASCADE)
    title = models.CharField(max_length=200, verbose_name="제목")
    content = models.TextField(verbose_name="내용")
    screenshot = models.FileField(upload_to=uuid_upload_path, blank=True, null=True, validators=[validate_community_image], verbose_name="스크린샷")
    views = models.PositiveIntegerField(default=0, verbose_name="조회수")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ['-created_at']

    def __str__(self):
        return f"[Community] {self.title}"
