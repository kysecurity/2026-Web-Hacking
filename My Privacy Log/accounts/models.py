# pyrefly: ignore [missing-import]
from django.contrib.auth.models import AbstractBaseUser, BaseUserManager, PermissionsMixin
# pyrefly: ignore [missing-import]
from django.db import models
# pyrefly: ignore [missing-import]
from django.utils import timezone
# pyrefly: ignore [missing-import]
from django.utils.translation import gettext_lazy as _
import uuid
import os

def profile_upload_path(instance, filename):
    ext = filename.split('.')[-1].lower()
    filename = f"{uuid.uuid4()}.{ext}"
    return os.path.join('profiles', filename)

class CustomUserManager(BaseUserManager):
    def create_user(self, email, password=None, **extra_fields):
        if not email:
            raise ValueError("The Email field must be set")
        email = self.normalize_email(email)
        user = self.model(email=email, **extra_fields)
        user.set_password(password)
        user.save(using=self._db)
        return user

    def create_superuser(self, email, password=None, **extra_fields):
        extra_fields.setdefault('is_staff', True)
        extra_fields.setdefault('is_superuser', True)

        if extra_fields.get('is_staff') is not True:
            raise ValueError('Superuser must have is_staff=True.')
        if extra_fields.get('is_superuser') is not True:
            raise ValueError('Superuser must have is_superuser=True.')

        return self.create_user(email, password, **extra_fields)

class CustomUser(AbstractBaseUser, PermissionsMixin):
    ROLE_CHOICES = (
        ('ADMIN', '관리자'),
        ('USER', '일반 사용자'),
    )
    email = models.EmailField(_('email address'), unique=True)
    nickname = models.CharField(max_length=50, blank=True)
    profile_picture = models.ImageField(upload_to=profile_upload_path, blank=True, null=True)
    role = models.CharField(max_length=10, choices=ROLE_CHOICES, default='USER')
    
    is_staff = models.BooleanField(default=False)
    is_active = models.BooleanField(default=True)
    date_joined = models.DateTimeField(default=timezone.now)

    objects = CustomUserManager()

    USERNAME_FIELD = 'email'
    REQUIRED_FIELDS = []

    class Meta:
        verbose_name = _('user')
        verbose_name_plural = _('users')

    def __str__(self):
        return self.email

class AuditLog(models.Model):
    EVENT_TYPES = (
        ('LOGIN_SUCCESS', '로그인 성공'),
        ('LOGIN_FAIL', '로그인 실패'),
        ('FILE_DOWNLOAD', '파일 다운로드'),
        ('FILE_UPLOAD', '파일 업로드'),
        ('PRIVILEGE_CHANGE', '권한 변경'),
    )
    user = models.ForeignKey(CustomUser, on_delete=models.SET_NULL, null=True, blank=True)
    ip_address = models.GenericIPAddressField()
    event_type = models.CharField(max_length=20, choices=EVENT_TYPES)
    details = models.TextField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ['-created_at']
