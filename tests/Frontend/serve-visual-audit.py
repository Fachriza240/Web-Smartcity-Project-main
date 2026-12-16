import argparse
import json
import mimetypes
from http.cookies import SimpleCookie
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import unquote, urlsplit

parser = argparse.ArgumentParser()
parser.add_argument('--manifest', required=True)
parser.add_argument('--public', required=True)
parser.add_argument('--port', type=int, default=8012)
args = parser.parse_args()
manifest = Path(args.manifest).resolve()
public = Path(args.public).resolve()
pages = {}
for line in manifest.read_text(encoding='utf-8').splitlines():
    page = json.loads(line)
    pages[(page['role'], page['url'])] = page
files = {page['file']: page for page in pages.values()}
origin = f'http://127.0.0.1:{args.port}'


class Handler(BaseHTTPRequestHandler):
    def send(self, data, content_type, role=None):
        self.send_response(200)
        self.send_header('Content-Type', content_type)
        self.send_header('Content-Length', str(len(data)))
        self.send_header('Cache-Control', 'no-store')
        if role:
            self.send_header('Set-Cookie', f'visual_role={role}; Path=/; SameSite=Strict')
        self.end_headers()
        self.wfile.write(data)

    def render(self, page):
        html = (manifest.parent / page['file']).read_text(encoding='utf-8')
        html = html.replace('http://localhost', origin)
        self.send(html.encode('utf-8'), 'text/html; charset=utf-8', page['role'])

    def do_GET(self):
        requested = urlsplit(self.path)
        pathname = unquote(requested.path)
        if pathname == '/audit-index':
            links = ''.join(f'<li><a href="/audit/{page["file"]}">{page["role"]}: {page["url"]}</a></li>' for page in pages.values())
            self.send(f'<!doctype html><html lang="en"><meta charset="utf-8"><title>Visual audit pages</title><h1>Visual audit pages</h1><ul>{links}</ul></html>'.encode(), 'text/html; charset=utf-8')
            return
        if pathname.startswith('/audit/') and pathname.rsplit('/', 1)[-1] in files:
            self.render(files[pathname.rsplit('/', 1)[-1]])
            return
        asset = (public / pathname.lstrip('/')).resolve()
        if asset.is_relative_to(public) and asset.is_file():
            self.send(asset.read_bytes(), mimetypes.guess_type(str(asset))[0] or 'application/octet-stream')
            return
        cookies = SimpleCookie(self.headers.get('Cookie', ''))
        role = cookies['visual_role'].value if 'visual_role' in cookies else 'guest'
        for page in pages.values():
            target = urlsplit(page['url'])
            if page['role'] == role and target.path == pathname and target.query == requested.query:
                self.render(page)
                return
        self.send_error(404)

    def do_POST(self):
        self.send_error(405, 'Visual audit is read-only')

    def log_message(self, format, *values):
        pass


print(f'Visual audit ready: {origin}/audit-index ({len(pages)} pages)', flush=True)
ThreadingHTTPServer(('127.0.0.1', args.port), Handler).serve_forever()
