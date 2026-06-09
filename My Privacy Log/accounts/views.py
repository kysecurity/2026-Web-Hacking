# pyrefly: ignore [missing-import]
from django.contrib.auth.views import LoginView, PasswordChangeView
# pyrefly: ignore [missing-import]
from django.core.cache import cache
# pyrefly: ignore [missing-import]
from django.shortcuts import render, redirect
# pyrefly: ignore [missing-import]
from django.contrib.auth import login, logout
# pyrefly: ignore [missing-import]
from django.contrib.auth.forms import UserCreationForm
# pyrefly: ignore [missing-import]
from django.contrib.auth.decorators import login_required
# pyrefly: ignore [missing-import]
from django.contrib import messages
# pyrefly: ignore [missing-import]
from django.urls import reverse_lazy
# pyrefly: ignore [missing-import]
from django.contrib.auth import views as auth_views
from .models import CustomUser, AuditLog
from .forms import ProfileUpdateForm

class CustomLoginView(auth_views.LoginView):
    template_name = 'accounts/login.html'
    
    def form_valid(self, form):
        user = form.get_user()
        AuditLog.objects.create(
            user=user,
            ip_address=self.request.META.get('REMOTE_ADDR', '127.0.0.1') or '127.0.0.1',
            event_type='LOGIN_SUCCESS',
            details=f'User {user.email} authenticated'
        )
        return super().form_valid(form)

    def form_invalid(self, form):
        AuditLog.objects.create(
            ip_address=self.request.META.get('REMOTE_ADDR', '127.0.0.1') or '127.0.0.1',
            event_type='LOGIN_FAIL',
            details=f'Failed login attempt'
        )
        return super().form_invalid(form)

class CustomUserCreationForm(UserCreationForm):
    class Meta:
        model = CustomUser
        fields = ('email',)

    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        if 'username' in self.fields:
            del self.fields['username']

def register(request):
    if request.method == 'POST':
        form = CustomUserCreationForm(request.POST)
        if form.is_valid():
            user = form.save()
            login(request, user, backend='django.contrib.auth.backends.ModelBackend')
            return redirect('logs:entry_list')
    else:
        form = CustomUserCreationForm()
    return render(request, 'accounts/register.html', {'form': form})

def find_id(request):
    if request.method == 'POST':
        email = request.POST.get('email')
        exists = CustomUser.objects.filter(email=email).exists()
        return render(request, 'accounts/find_id.html', {'email': email, 'exists': exists, 'searched': True})
    return render(request, 'accounts/find_id.html', {'searched': False})

@login_required
def settings_profile(request):
    if request.method == 'POST':
        form = ProfileUpdateForm(request.POST, request.FILES, instance=request.user)
        if form.is_valid():
            form.save()
            messages.success(request, '프로필 정보가 저장되었습니다.')
            return redirect('accounts:settings_profile')
    else:
        form = ProfileUpdateForm(instance=request.user)
    return render(request, 'accounts/settings_profile.html', {'form': form})

class CustomPasswordChangeView(PasswordChangeView):
    template_name = 'accounts/settings_password.html'
    success_url = reverse_lazy('accounts:settings_password')
    
    def form_valid(self, form):
        messages.success(self.request, '비밀번호가 성공적으로 변경되었습니다.')
        return super().form_valid(form)

@login_required
def settings_delete(request):
    if request.method == 'POST':
        user = request.user
        logout(request)
        user.delete()
        messages.success(request, '계정이 안전하게 삭제되었습니다. 이용해 주셔서 감사합니다.')
        return redirect('accounts:login')
    return render(request, 'accounts/settings_delete.html')

