# pyrefly: ignore [missing-import]
from django.contrib.auth.signals import user_logged_in, user_login_failed
# pyrefly: ignore [missing-import]
from django.db.models.signals import post_save
# pyrefly: ignore [missing-import]
from django.dispatch import receiver
from .models import AuditLog, CustomUser

@receiver(user_logged_in)
def log_user_login(sender, request, user, **kwargs):
    AuditLog.objects.create(
        user=user,
        ip_address=request.META.get('REMOTE_ADDR', '127.0.0.1') or '127.0.0.1',
        event_type='LOGIN_SUCCESS',
        details=f'User {user.email} logged in'
    )

@receiver(user_login_failed)
def log_user_login_failed(sender, credentials, request, **kwargs):
    AuditLog.objects.create(
        ip_address=request.META.get('REMOTE_ADDR', '127.0.0.1') or '127.0.0.1',
        event_type='LOGIN_FAIL',
        details=f'Failed login attempt for: {credentials.get("username", "unknown")}'
    )

@receiver(post_save, sender='boards.SecurityLibrary')
def log_library_change(sender, instance, created, **kwargs):
    action = 'created' if created else 'updated'
    AuditLog.objects.create(
        user=instance.author,
        ip_address='SYSTEM', # Internal action
        event_type='FILE_UPLOAD' if instance.attachment else 'PRIVILEGE_CHANGE',
        details=f'Security item "{instance.title}" was {action}'
    )
