# pyrefly: ignore [missing-import]
from django.urls import path
from . import views

app_name = 'logs'

urlpatterns = [
    path('', views.EntryListView.as_view(), name='entry_list'),
    path('new/', views.EntryCreateView.as_view(), name='entry_create'),
    path('<int:pk>/edit/', views.EntryUpdateView.as_view(), name='entry_update'),
    path('<int:pk>/delete/', views.EntryDeleteView.as_view(), name='entry_delete'),
]
