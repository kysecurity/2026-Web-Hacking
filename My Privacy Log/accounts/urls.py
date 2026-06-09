# pyrefly: ignore [missing-import]
from django.urls import path
# pyrefly: ignore [missing-import]
from django.contrib.auth import views as auth_views
from . import views

app_name = 'accounts'

urlpatterns = [
    # 로그인 폼을 CustomLoginView로 교체 (필요 시)
    path('login/', views.CustomLoginView.as_view(), name='login'),
    path('logout/', auth_views.LogoutView.as_view(), name='logout'),
    path('register/', views.register, name='register'),
    
    # 아이디 확인
    path('find_id/', views.find_id, name='find_id'),
    
    # 비밀번호 초기화 플로우 (이메일 기반)
    path('password_reset/', auth_views.PasswordResetView.as_view(template_name='accounts/password_reset_form.html', success_url='/accounts/password_reset/done/', email_template_name='accounts/password_reset_email.html'), name='password_reset'),
    path('password_reset/done/', auth_views.PasswordResetDoneView.as_view(template_name='accounts/password_reset_done.html'), name='password_reset_done'),
    path('reset/<uidb64>/<token>/', auth_views.PasswordResetConfirmView.as_view(template_name='accounts/password_reset_confirm.html', success_url='/accounts/reset/done/'), name='password_reset_confirm'),
    path('reset/done/', auth_views.PasswordResetCompleteView.as_view(template_name='accounts/password_reset_complete.html'), name='password_reset_complete'),

    # 계정 설정 (Settings)
    path('settings/profile/', views.settings_profile, name='settings_profile'),
    path('settings/password/', views.CustomPasswordChangeView.as_view(), name='settings_password'),
    path('settings/delete/', views.settings_delete, name='settings_delete'),
]
