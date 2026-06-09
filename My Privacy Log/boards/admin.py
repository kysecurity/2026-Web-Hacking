# pyrefly: ignore [missing-import]
from django.contrib import admin
from .models import SecurityLibrary, CommunityPost

admin.site.register(SecurityLibrary)
admin.site.register(CommunityPost)
