FROM python:3.11-slim
WORKDIR /app
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt
COPY app.py .
RUN echo "FLAG{sst1_j1nj42_w4f_byp4ss_rc3_r00t_0wn3d}" > /flag.txt
EXPOSE 9008
CMD ["python", "app.py"]
