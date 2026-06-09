# pyrefly: ignore [missing-import]
from django.db import models
# pyrefly: ignore [missing-import]
from django.conf import settings

class PrivacyEntry(models.Model):
    user = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.CASCADE, related_name='privacy_logs')
    site_name = models.CharField(max_length=200, verbose_name="사이트명")
    join_date = models.DateField(verbose_name="가입일")
    provided_info = models.TextField(verbose_name="제공한 개인정보 항목")
    marketing_consent = models.BooleanField(default=False, verbose_name="마케팅 동의 여부")
    memo = models.TextField(blank=True, verbose_name="메모")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ['-join_date']

    def __str__(self):
        return f"{self.site_name} - {self.user.email}"
