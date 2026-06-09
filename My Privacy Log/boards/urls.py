# pyrefly: ignore [missing-import]
from django.urls import path
from . import views

app_name = 'boards'

urlpatterns = [
    # Security Library
    path('library/', views.LibraryListView.as_view(), name='library_list'),
    path('library/new/', views.LibraryCreateView.as_view(), name='library_create'),
    path('library/<int:pk>/', views.LibraryDetailView.as_view(), name='library_detail'),
    path('library/<int:pk>/edit/', views.LibraryUpdateView.as_view(), name='library_update'),
    path('library/<int:pk>/delete/', views.LibraryDeleteView.as_view(), name='library_delete'),

    # Community
    path('community/', views.CommunityListView.as_view(), name='community_list'),
    path('community/new/', views.CommunityCreateView.as_view(), name='community_create'),
    path('community/<int:pk>/', views.CommunityDetailView.as_view(), name='community_detail'),
    path('community/<int:pk>/edit/', views.CommunityUpdateView.as_view(), name='community_update'),
    path('community/<int:pk>/delete/', views.CommunityDeleteView.as_view(), name='community_delete'),
]
