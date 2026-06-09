# pyrefly: ignore [missing-import]
from django.urls import reverse_lazy
# pyrefly: ignore [missing-import]
from django.views.generic import ListView, CreateView, UpdateView, DeleteView
# pyrefly: ignore [missing-import]
from django.contrib.auth.mixins import LoginRequiredMixin
from .models import PrivacyEntry
from collections import Counter
import json
import re

class EntryListView(LoginRequiredMixin, ListView):
    model = PrivacyEntry
    template_name = 'logs/entry_list.html'
    context_object_name = 'entries'

    def get_queryset(self):
        return PrivacyEntry.objects.filter(user=self.request.user)

    def get_context_data(self, **kwargs):
        context = super().get_context_data(**kwargs)
        qs = self.get_queryset()
        
        # 1. 정보 항목 빈도수 계산
        counter = Counter()
        for entry in qs:
            # 쉼표나 줄바꿈 등으로 단어 분리
            words = re.split(r'[,\n]+', entry.provided_info or '')
            for w in words:
                w = w.strip()
                if w:
                    counter[w] += 1
                    
        top_items = counter.most_common(12)
        chart_labels = [item[0] for item in top_items]
        chart_data = [item[1] for item in top_items]
        
        context['chart_labels_json'] = json.dumps(chart_labels, ensure_ascii=False)
        context['chart_data_json'] = json.dumps(chart_data)
        
        # 2. 마케팅 동의 사이트 목록
        context['marketing_entries'] = qs.filter(marketing_consent=True).order_by('-join_date')
        
        return context

class EntryCreateView(LoginRequiredMixin, CreateView):
    model = PrivacyEntry
    template_name = 'logs/entry_form.html'
    fields = ['site_name', 'join_date', 'provided_info', 'marketing_consent', 'memo']
    success_url = reverse_lazy('logs:entry_list')

    def form_valid(self, form):
        form.instance.user = self.request.user
        return super().form_valid(form)

class EntryUpdateView(LoginRequiredMixin, UpdateView):
    model = PrivacyEntry
    template_name = 'logs/entry_form.html'
    fields = ['site_name', 'join_date', 'provided_info', 'marketing_consent', 'memo']
    success_url = reverse_lazy('logs:entry_list')

    def get_queryset(self):
        return PrivacyEntry.objects.filter(user=self.request.user)

class EntryDeleteView(LoginRequiredMixin, DeleteView):
    model = PrivacyEntry
    template_name = 'logs/entry_confirm_delete.html'
    success_url = reverse_lazy('logs:entry_list')

    def get_queryset(self):
        return PrivacyEntry.objects.filter(user=self.request.user)
