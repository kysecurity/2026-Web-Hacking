#!/usr/bin/env python3
"""간단한 PostgreSQL 메트릭 Mock Exporter"""

import os
import http.server
import socketserver
import psycopg2
from datetime import datetime
import threading
import time

PORT = 9187

class PostgresMetricsHandler(http.server.BaseHTTPRequestHandler):
    def do_GET(self):
        if self.path == '/metrics' or self.path.startswith('/metrics?'):
            try:
                metrics = self.get_postgres_metrics()
                self.send_response(200)
                self.send_header('Content-type', 'text/plain')
                self.end_headers()
                self.wfile.write(metrics.encode())
            except Exception as e:
                self.send_response(500)
                self.send_header('Content-type', 'text/plain')
                self.end_headers()
                self.wfile.write(f"Error: {e}".encode())
        else:
            self.send_response(404)
            self.end_headers()

    def get_postgres_metrics(self):
        try:
            conn = psycopg2.connect(
                host="127.0.0.1",
                port=5432,
                dbname="ctf_platform",
                user="ctf_user",
                password=os.environ.get("DB_PASSWORD", "")
            )
            cur = conn.cursor()

            # 기본 연결 정보
            cur.execute("SELECT count(*) FROM pg_stat_activity WHERE state='active'")
            active_connections = cur.fetchone()[0]

            cur.execute("SELECT count(*) FROM users")
            total_users = cur.fetchone()[0]

            cur.execute("SELECT count(*) FROM submissions")
            total_submissions = cur.fetchone()[0]

            cur.execute("SELECT count(*) FROM challenges")
            total_challenges = cur.fetchone()[0]

            cur.close()
            conn.close()

            metrics = f"""# HELP postgres_up PostgreSQL server is up
# TYPE postgres_up gauge
postgres_up 1

# HELP postgres_active_connections Number of active connections
# TYPE postgres_active_connections gauge
postgres_active_connections {active_connections}

# HELP ctf_total_users Total number of users
# TYPE ctf_total_users gauge
ctf_total_users {total_users}

# HELP ctf_total_submissions Total number of flag submissions
# TYPE ctf_total_submissions gauge
ctf_total_submissions {total_submissions}

# HELP ctf_total_challenges Total number of challenges
# TYPE ctf_total_challenges gauge
ctf_total_challenges {total_challenges}

# HELP postgres_scrape_timestamp_seconds Last scrape timestamp
# TYPE postgres_scrape_timestamp_seconds gauge
postgres_scrape_timestamp_seconds {time.time()}
"""
            return metrics

        except Exception as e:
            return f"""# HELP postgres_up PostgreSQL server is up
# TYPE postgres_up gauge
postgres_up 0
"""

    def log_message(self, format, *args):
        pass  # 로그 출력 비활성화

if __name__ == "__main__":
    print(f"PostgreSQL Metrics Exporter starting on port {PORT}...")
    with socketserver.TCPServer(("", PORT), PostgresMetricsHandler) as httpd:
        print(f"Serving at http://localhost:{PORT}/metrics")
        httpd.serve_forever()