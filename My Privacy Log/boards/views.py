# pyrefly: ignore [missing-import]
from django.urls import reverse_lazy
# pyrefly: ignore [missing-import]
from django.views.generic import ListView, DetailView, CreateView, UpdateView, DeleteView
# pyrefly: ignore [missing-import]
from django.contrib.auth.mixins import LoginRequiredMixin, UserPassesTestMixin
from .models import SecurityLibrary, CommunityPost

# -------------------------------------------------------------
# Security Library Views (Admins only for Create/Update/Delete)
# -------------------------------------------------------------
class LibraryListView(LoginRequiredMixin, ListView):
    model = SecurityLibrary
    template_name = 'boards/library_list.html'
    context_object_name = 'posts'
    paginate_by = 10

class LibraryDetailView(LoginRequiredMixin, DetailView):
    model = SecurityLibrary
    template_name = 'boards/library_detail.html'
    context_object_name = 'post'

    def get(self, request, *args, **kwargs):
        response = super().get(request, *args, **kwargs)
        self.object.views += 1
        self.object.save(update_fields=['views'])
        return response

class LibraryCreateView(LoginRequiredMixin, UserPassesTestMixin, CreateView):
    model = SecurityLibrary
    template_name = 'boards/board_form.html'
    fields = ['title', 'content', 'attachment']
    success_url = reverse_lazy('boards:library_list')

    def test_func(self):
        return self.request.user.is_staff

    def form_valid(self, form):
        form.instance.author = self.request.user
        return super().form_valid(form)

class LibraryUpdateView(LoginRequiredMixin, UserPassesTestMixin, UpdateView):
    model = SecurityLibrary
    template_name = 'boards/board_form.html'
    fields = ['title', 'content', 'attachment']

    def test_func(self):
        return self.request.user.is_staff

    def get_success_url(self):
        return reverse_lazy('boards:library_detail', kwargs={'pk': self.object.pk})

class LibraryDeleteView(LoginRequiredMixin, UserPassesTestMixin, DeleteView):
    model = SecurityLibrary
    template_name = 'boards/board_confirm_delete.html'
    success_url = reverse_lazy('boards:library_list')

    def test_func(self):
        return self.request.user.is_staff


# -------------------------------------------------------------
# Community Views (Author only for Update/Delete)
# -------------------------------------------------------------
class CommunityListView(LoginRequiredMixin, ListView):
    model = CommunityPost
    template_name = 'boards/community_list.html'
    context_object_name = 'posts'
    paginate_by = 10

class CommunityDetailView(LoginRequiredMixin, DetailView):
    model = CommunityPost
    template_name = 'boards/community_detail.html'
    context_object_name = 'post'

    def get(self, request, *args, **kwargs):
        response = super().get(request, *args, **kwargs)
        self.object.views += 1
        self.object.save(update_fields=['views'])
        return response

class CommunityCreateView(LoginRequiredMixin, CreateView):
    model = CommunityPost
    template_name = 'boards/board_form.html'
    fields = ['title', 'content', 'screenshot']
    success_url = reverse_lazy('boards:community_list')

    def form_valid(self, form):
        form.instance.author = self.request.user
        return super().form_valid(form)

class CommunityUpdateView(LoginRequiredMixin, UserPassesTestMixin, UpdateView):
    model = CommunityPost
    template_name = 'boards/board_form.html'
    fields = ['title', 'content', 'screenshot']

    def test_func(self):
        post = self.get_object()
        return self.request.user == post.author or self.request.user.is_superuser

    def get_success_url(self):
        return reverse_lazy('boards:community_detail', kwargs={'pk': self.object.pk})

class CommunityDeleteView(LoginRequiredMixin, UserPassesTestMixin, DeleteView):
    model = CommunityPost
    template_name = 'boards/board_confirm_delete.html'
    success_url = reverse_lazy('boards:community_list')

    def test_func(self):
        post = self.get_object()
        return self.request.user == post.author or self.request.user.is_superuser
