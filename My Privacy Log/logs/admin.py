# pyrefly: ignore [missing-import]
from django.contrib import admin
from .models import PrivacyEntry

admin.site.register(PrivacyEntry)
