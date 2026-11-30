#!/usr/bin/env python3
"""
Local HTTPS Reverse Proxy for Production Rehearsal
Terminates TLS on 127.0.0.1:8443 and forwards traffic to 127.0.0.1:8080 (Staging).
"""

import http.client
import http.server
import os
import socketserver
import ssl
import sys
import urllib.parse

PROXY_HOST = "127.0.0.1"
PROXY_PORT = 8443
BACKEND_HOST = "127.0.0.1"
BACKEND_PORT = 8080

CERT_FILE = os.path.join(os.path.dirname(__file__), "..", ".runtime", "https-rehearsal", "server.crt")
KEY_FILE = os.path.join(os.path.dirname(__file__), "..", ".runtime", "https-rehearsal", "server.key")

class ReverseProxyHandler(http.server.BaseHTTPRequestHandler):
    protocol_version = "HTTP/1.1"

    def do_GET(self):
        self._handle_proxy("GET")

    def do_POST(self):
        self._handle_proxy("POST")

    def do_HEAD(self):
        self._handle_proxy("HEAD")

    def do_PUT(self):
        self._handle_proxy("PUT")

    def do_DELETE(self):
        self._handle_proxy("DELETE")

    def do_PATCH(self):
        self._handle_proxy("PATCH")

    def _handle_proxy(self, method):
        content_length = int(self.headers.get("Content-Length", 0))
        body = self.rfile.read(content_length) if content_length > 0 else None

        # Prepare headers for backend
        forward_headers = {}
        for key, val in self.headers.items():
            if key.lower() not in ["host", "connection", "forwarded"] and not key.lower().startswith("x-forwarded-"):
                forward_headers[key] = val

        forward_headers["Host"] = f"{PROXY_HOST}:{PROXY_PORT}"
        forward_headers["X-Forwarded-Proto"] = "https"
        forward_headers["X-Forwarded-Host"] = f"{PROXY_HOST}:{PROXY_PORT}"
        forward_headers["X-Forwarded-Port"] = str(PROXY_PORT)
        forward_headers["X-Forwarded-For"] = self.client_address[0]

        try:
            conn = http.client.HTTPConnection(BACKEND_HOST, BACKEND_PORT, timeout=30)
            conn.request(method, self.path, body=body, headers=forward_headers)
            response = conn.getresponse()

            response_body = response.read()

            self.send_response(response.status, response.reason)
            for key, val in response.getheaders():
                if key.lower() in ["transfer-encoding", "content-length", "connection"]:
                    continue
                # If backend redirected to http://127.0.0.1:8080, rewrite to https://127.0.0.1:8443
                if key.lower() == "location":
                    val = val.replace(f"http://{BACKEND_HOST}:{BACKEND_PORT}", f"https://{PROXY_HOST}:{PROXY_PORT}")
                    val = val.replace(f"http://{PROXY_HOST}:{PROXY_PORT}", f"https://{PROXY_HOST}:{PROXY_PORT}")
                self.send_header(key, val)

            self.send_header("Content-Length", str(len(response_body)))
            self.end_headers()

            if method != "HEAD":
                self.wfile.write(response_body)
            conn.close()
        except Exception as e:
            self.send_error(502, "Staging backend is unavailable")

    def log_message(self, format, *args):
        # Format logs cleanly
        sys.stderr.write(f"[HTTPS Proxy] {self.address_string()} - {format % args}\n")

class ThreadingHTTPServer(socketserver.ThreadingMixIn, http.server.HTTPServer):
    daemon_threads = True

def main():
    if not os.path.exists(CERT_FILE) or not os.path.exists(KEY_FILE):
        print(f"Certificate files missing. Looked for {CERT_FILE} and {KEY_FILE}")
        sys.exit(1)

    context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    context.load_cert_chain(certfile=CERT_FILE, keyfile=KEY_FILE)

    server = ThreadingHTTPServer((PROXY_HOST, PROXY_PORT), ReverseProxyHandler)
    server.socket = context.wrap_socket(server.socket, server_side=True)

    print(f"Local HTTPS Reverse Proxy listening on https://{PROXY_HOST}:{PROXY_PORT}")
    print(f"Forwarding TLS requests to http://{BACKEND_HOST}:{BACKEND_PORT}")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\nShutting down proxy.")
        server.server_close()

if __name__ == "__main__":
    main()

