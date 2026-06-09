# pyrefly: ignore [missing-import]
from django import forms
from .models import CustomUser

class ProfileUpdateForm(forms.ModelForm):
    class Meta:
        model = CustomUser
        fields = ('nickname', 'profile_picture')
        widgets = {
            'nickname': forms.TextInput(attrs={'class': 'form-control', 'placeholder': '새 표시 이름을 입력하세요'}),
            'profile_picture': forms.ClearableFileInput(attrs={'class': 'form-control'}),
        }
