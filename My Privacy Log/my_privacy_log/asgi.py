import os
# pyrefly: ignore [missing-import]
from django.core.asgi import get_asgi_application

os.environ.setdefault('DJANGO_SETTINGS_MODULE', 'my_privacy_log.settings')

application = get_asgi_application()
