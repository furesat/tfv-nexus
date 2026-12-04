#!/usr/bin/env python3
"""Bounded authorized public-site static capture. No scripts, cookies, or writes to WordPress."""
from __future__ import annotations

import argparse
import hashlib
import http.client
import ipaddress
import json
import posixpath
import socket
import ssl
import time
import zipfile
from collections import deque
from dataclasses import dataclass
from pathlib import Path
from urllib.parse import quote, urljoin, urlsplit, urlunsplit

from lxml import html, etree
import tinycss2
from tinycss2.ast import URLToken, StringToken

MIME_EXT = {
    'text/css': 'css', 'image/png': 'png', 'image/jpeg': 'jpg',
    'image/webp': 'webp', 'image/gif': 'gif', 'image/avif': 'avif',
    'image/x-icon': 'ico', 'image/vnd.microsoft.icon': 'ico',
    'font/woff': 'woff', 'font/woff2': 'woff2', 'font/ttf': 'ttf',
    'font/otf': 'otf', 'application/font-woff': 'woff',
    'application/font-woff2': 'woff2', 'application/vnd.ms-fontobject': 'eot',
}
HTML_TYPES = {'text/html', 'application/xhtml+xml'}
REDIRECTS = {301, 302, 303, 307, 308}
BLOCKED_TAGS = {'script', 'iframe', 'object', 'embed', 'portal', 'base', 'frame', 'frameset', 'applet', 'svg', 'math', 'template', 'noscript'}
RESOURCE_ATTRS = {'img': ('src',), 'source': ('src',), 'video': ('poster',), 'input': ('src',)}


class CloneError(ValueError):
    pass


def digest(data: bytes) -> str:
    return hashlib.sha256(data).hexdigest()


def normalize_url(raw: str) -> str:
    if not isinstance(raw, str) or not raw or len(raw) > 2048 or any(ord(c) < 33 for c in raw) or '\\' in raw:
        raise CloneError('Invalid or overlong URL')
    try:
        p = urlsplit(raw)
        host = (p.hostname or '').encode('idna').decode('ascii').lower().rstrip('.')
        port = p.port
    except (ValueError, UnicodeError) as exc:
        raise CloneError('Invalid URL authority') from exc
    if p.scheme.lower() not in ('http', 'https') or not host or p.username is not None or p.password is not None:
        raise CloneError('Only public HTTP(S) URLs without credentials are supported')
    if port not in (None, 443 if p.scheme.lower() == 'https' else 80):
        raise CloneError('Nonstandard ports are not supported')
    if host == 'localhost' or host.endswith(('.localhost', '.local', '.internal', '.onion')) or '.' not in host:
        raise CloneError('Local and private host names are not allowed')
    try:
        literal = ipaddress.ip_address(host)
    except ValueError:
        literal = None
    if literal is not None and not public_address(literal):
        raise CloneError('Nonpublic address')
    netloc = '[' + host + ']' if ':' in host else host
    return urlunsplit((p.scheme.lower(), netloc, quote(p.path or '/', safe="/%:@!$&'()*+,;=-._~"), quote(p.query, safe="%/:@!$&'()*+,;=?-._~"), ''))


def public_address(ip) -> bool:
    ip = ipaddress.ip_address(ip)
    if getattr(ip, 'ipv4_mapped', None) is not None:
        ip = ip.ipv4_mapped
    return ip.is_global and not ip.is_multicast and not ip.is_reserved and not ip.is_loopback and not ip.is_link_local and not ip.is_unspecified


def resolve_public(host: str, port: int) -> list[str]:
    try:
        addresses = list(dict.fromkeys(row[4][0] for row in socket.getaddrinfo(host, port, type=socket.SOCK_STREAM)))
    except OSError as exc:
        raise CloneError('DNS resolution failed') from exc
    if not addresses or any(not public_address(ip) for ip in addresses):
        raise CloneError('DNS returned a nonpublic or mixed address set')
    return addresses


class PinnedHTTPS(http.client.HTTPSConnection):
    """Connect to the previously checked address; retain hostname/SNI and CA validation."""
    def __init__(self, host: str, address: str, timeout: float):
        super().__init__(host, 443, timeout=timeout, context=ssl.create_default_context())
        self.address = address

    def connect(self):
        raw = socket.create_connection((self.address, self.port), self.timeout)
        try:
            self.sock = self._context.wrap_socket(raw, server_hostname=self.host)
        except BaseException:
            raw.close()
            raise


@dataclass(frozen=True)
class Response:
    url: str
    mime: str
    body: bytes


@dataclass
class Limits:
    pages: int = 12
    assets: int = 120
    request_bytes: int = 4 * 1024 * 1024
    total_bytes: int = 32 * 1024 * 1024
    seconds: int = 90
    requests: int = 220

    def validate(self):
        for name, lo, hi in [('pages',1,40),('assets',1,300),('request_bytes',1024,8*1024*1024),('total_bytes',1024,64*1024*1024),('seconds',1,180),('requests',1,450)]:
            value = getattr(self, name)
            if type(value) is not int or not lo <= value <= hi:
                raise CloneError('Invalid limit: ' + name)
        return self


class Fetcher:
    def __init__(self, limits: Limits):
        self.limits = limits.validate()
        self.start = time.monotonic()
        self.bytes = 0
        self.requests = 0

    def get(self, url: str, allowed_hosts: set[str]) -> Response:
        url = normalize_url(url)
        for _ in range(5):
            p = urlsplit(url)
            if p.hostname not in allowed_hosts:
                raise CloneError('Host not authorized for this capture')
            left = self.limits.seconds - (time.monotonic() - self.start)
            if left <= 0 or self.requests >= self.limits.requests:
                raise CloneError('Capture time or request budget exhausted')
            port = 443 if p.scheme == 'https' else 80
            ip = resolve_public(p.hostname, port)[0]
            timeout = min(8.0, left)
            conn = PinnedHTTPS(p.hostname, ip, timeout) if p.scheme == 'https' else http.client.HTTPConnection(ip, 80, timeout=timeout)
            self.requests += 1
            try:
                path = (p.path or '/') + ('?' + p.query if p.query else '')
                conn.request('GET', path, headers={'Host': p.netloc, 'User-Agent': 'TFV-Nexus-Clone/0.1', 'Accept-Encoding': 'identity', 'Connection': 'close', 'Accept': '*/*'})
                res = conn.getresponse()
                if res.status in REDIRECTS:
                    dest = normalize_url(urljoin(url, res.getheader('Location', '')))
                    if p.scheme == 'https' and urlsplit(dest).scheme != 'https':
                        raise CloneError('HTTPS downgrade refused')
                    url = dest
                    continue
                if res.status != 200:
                    raise CloneError('HTTP status ' + str(res.status))
                if res.getheader('Content-Encoding', 'identity').lower() not in ('identity', ''):
                    raise CloneError('Encoded response refused; request identity encoding')
                cap = min(self.limits.request_bytes, self.limits.total_bytes - self.bytes)
                if cap <= 0:
                    raise CloneError('Capture byte budget exhausted')
                content_length = res.getheader('Content-Length')
                if content_length is not None and (not content_length.isdecimal() or int(content_length) > cap):
                    raise CloneError('Response length exceeds budget')
                data = res.read(cap + 1)
                self.bytes += len(data)
                if len(data) > cap:
                    raise CloneError('Response exceeds budget')
                mime = res.getheader('Content-Type', '').split(';', 1)[0].strip().lower()
                return Response(url, mime, data)
            except (OSError, http.client.HTTPException) as exc:
                raise CloneError('Public HTTP request failed') from exc
            finally:
                conn.close()
        raise CloneError('Redirect limit exceeded')


def relative_path(source_path: str, dest: str) -> str:
    return posixpath.relpath(dest, posixpath.dirname(source_path) or '.')


def safe_text(element) -> str:
    return ' '.join(element.text_content().split())[:4000]


def path_for(url: str, ext: str, kind='assets') -> str:
    return kind + '/' + digest(url.encode())[:32] + '.' + ext


def valid_asset_bytes(mime: str, body: bytes) -> bool:
    if mime == 'text/css':
        return b'\x00' not in body
    if mime == 'image/png': return body.startswith(b'\x89PNG\r\n\x1a\n')
    if mime == 'image/jpeg': return body.startswith(b'\xff\xd8\xff')
    if mime == 'image/gif': return body.startswith((b'GIF87a', b'GIF89a'))
    if mime == 'image/webp': return body.startswith(b'RIFF') and body[8:12] == b'WEBP'
    if mime == 'image/avif': return body[4:8] == b'ftyp' and body[8:32].find(b'avif') >= 0
    if mime in ('image/x-icon', 'image/vnd.microsoft.icon'): return body.startswith(b'\x00\x00\x01\x00')
    if MIME_EXT.get(mime) == 'woff': return body.startswith(b'wOFF')
    if MIME_EXT.get(mime) == 'woff2': return body.startswith(b'wOF2')
    if MIME_EXT.get(mime) == 'ttf': return body.startswith((b'\x00\x01\x00\x00', b'true'))
    if MIME_EXT.get(mime) == 'otf': return body.startswith(b'OTTO')
    # EOT has no simple leading magic: do not copy it in this initial engine.
    return False


class Capture:
    def __init__(self, url: str, *, authorized: bool, limits: Limits | None = None, asset_hosts=(), aliases=(), fetcher=None):
        if authorized is not True:
            raise CloneError('Explicit permission to reproduce the source and assets is required')
        self.url = normalize_url(url)
        self.limits = (limits or Limits()).validate()
        self.page_hosts = {urlsplit(self.url).hostname}
        self.page_hosts.update(self._host(h) for h in aliases)
        self.asset_hosts = self.page_hosts | {self._host(h) for h in asset_hosts}
        if len(self.asset_hosts) > 16:
            raise CloneError('Too many authorized hosts')
        self.fetch = fetcher or Fetcher(self.limits)
        self.files: dict[str, bytes] = {}
        self.pages: dict[str, dict] = {}
        self.assets: dict[str, dict | None] = {}
        self.queue = deque([self.url])
        self.queued = {self.url}
        self.links: list[tuple] = []
        self.trees: dict[str, tuple] = {}
        self.issues: list[dict] = []

    @staticmethod
    def _host(host: str) -> str:
        if not isinstance(host, str) or any(c in host for c in '/?#@\\:'):
            raise CloneError('Expected an explicit hostname, not a URL')
        return urlsplit(normalize_url('https://' + host + '/')).hostname

    def issue(self, code, location, detail=''):
        if len(self.issues) < 500:
            self.issues.append({'code': code, 'location': location, 'detail': str(detail)[:200]})

    def _ref(self, base: str, raw: str, hosts: set[str]) -> str | None:
        if not raw or raw.startswith('#'):
            return None
        try:
            target = normalize_url(urljoin(base, raw.strip()))
            if urlsplit(target).hostname not in hosts:
                raise CloneError('Host not authorized')
            return target
        except (CloneError, ValueError):
            self.issue('blocked_reference', base)
            return None

    def asset(self, base: str, raw: str, source_path: str, depth=0) -> str:
        if raw.startswith('#'):
            return raw
        if depth > 8:
            self.issue('css_depth_limit', base)
            return 'about:blank'
        url = self._ref(base, raw, self.asset_hosts)
        if url is None:
            return 'about:blank'
        if url in self.assets:
            entry = self.assets[url]
            return relative_path(source_path, entry['path']) if entry else 'about:blank'
        if len(self.assets) >= self.limits.assets:
            self.issue('asset_limit', base)
            return 'about:blank'
        self.assets[url] = None  # count failed assets too; prevents repeated fetches
        try:
            res = self.fetch.get(url, self.asset_hosts)
            if res.mime not in MIME_EXT or not valid_asset_bytes(res.mime, res.body):
                raise CloneError('Unsupported or invalid asset MIME/signature: ' + res.mime)
            local = path_for(url, MIME_EXT[res.mime])
            entry = {'source': url, 'final_url': res.url, 'path': local, 'mime': res.mime}
            self.assets[url] = entry  # register before CSS recursion
            content = res.body
            if res.mime == 'text/css':
                rules, _ = tinycss2.parse_stylesheet_bytes(content, skip_comments=False, skip_whitespace=False)
                rules = [r for r in rules if r.type != 'error']
                self._css_tokens(rules, res.url, local, depth + 1)
                content = tinycss2.serialize(rules).encode('utf-8')
            self.files[local] = content
            entry.update({'sha256': digest(content), 'bytes': len(content)})
            return relative_path(source_path, local)
        except (CloneError, ValueError, UnicodeError, RecursionError, TypeError) as exc:
            self.assets[url] = None
            self.issue('asset_unavailable', url, exc)
            return 'about:blank'

    def _css_tokens(self, tokens, base, path, depth):
        for i, t in enumerate(tokens):
            if t.type == 'url':
                new = self.asset(base, t.value, path, depth)
                tokens[i] = URLToken(t.source_line, t.source_column, new, 'url(' + json.dumps(new) + ')')
            elif t.type == 'function' and t.lower_name == 'url':
                values = [v for v in t.arguments if v.type not in ('whitespace', 'comment')]
                new = self.asset(base, values[0].value, path, depth) if len(values) == 1 and values[0].type == 'string' else 'about:blank'
                tokens[i] = URLToken(t.source_line, t.source_column, new, 'url(' + json.dumps(new) + ')')
            elif t.type == 'function' and t.lower_name in ('expression', 'image-set', '-webkit-image-set'):
                # image-set can accept naked strings that are URLs. Avoid unhandled fetch paths.
                tokens[i] = URLToken(t.source_line, t.source_column, 'about:blank', 'url("about:blank")')
                self.issue('unsupported_css_function', base, t.lower_name)
            else:
                if t.type == 'at-rule' and t.lower_at_keyword == 'import':
                    first = next((v for v in t.prelude if v.type not in ('whitespace','comment')), None)
                    if first is not None and first.type == 'string':
                        new = self.asset(base, first.value, path, depth)
                        idx = t.prelude.index(first)
                        t.prelude[idx] = StringToken(first.source_line, first.source_column, new, json.dumps(new))
                for name in ('arguments', 'content', 'prelude', 'value'):
                    value = getattr(t, name, None)
                    if isinstance(value, list):
                        self._css_tokens(value, base, path, depth)

    def css_text(self, text, base, path, inline=False):
        rules = tinycss2.parse_declaration_list(text) if inline else tinycss2.parse_stylesheet(text)
        # Invalid syntax is not reproduced as executable CSS.
        rules = [r for r in rules if r.type != 'error']
        self._css_tokens(rules, base, path, 0)
        return tinycss2.serialize(rules)

    def _enqueue(self, url):
        if url not in self.queued and len(self.queued) < self.limits.pages:
            self.queued.add(url)
            self.queue.append(url)
        elif url not in self.queued:
            self.issue('page_limit', url)

    def _page(self, url):
        res = self.fetch.get(url, self.page_hosts)
        if res.mime not in HTML_TYPES:
            raise CloneError('Page did not return HTML')
        path = 'index.html' if url == self.url else path_for(url, 'html', 'pages')
        tree = html.document_fromstring(res.body, parser=html.HTMLParser(no_network=True, recover=True, huge_tree=False))
        source_title = tree.xpath('string(//title)')[:300]
        content = []
        main = tree.xpath('//main|//*[@role="main"]|//article')
        body = tree.find('body')
        root = main[0] if main else (body if body is not None else tree)
        for el in root.xpath('.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//p|.//ul|.//ol|.//img')[:200]:
            tag = el.tag.lower() if isinstance(el.tag, str) else ''
            if tag in ('ul', 'ol'):
                items = [safe_text(li) for li in el.xpath('./li')[:50] if safe_text(li)]
                if items:
                    content.append({'kind': 'list', 'ordered': tag == 'ol', 'items': items})
            elif tag == 'img':
                # Images are mapped after assets are captured. Do not copy data URLs to metadata.
                src = self._ref(res.url, el.get('src', ''), self.asset_hosts)
                if src:
                    content.append({'kind': 'image', 'source': src, 'alt': el.get('alt', '')[:300]})
            else:
                value = safe_text(el)
                if value:
                    content.append({'kind': 'heading' if tag.startswith('h') else 'paragraph', 'level': int(tag[1]) if tag.startswith('h') else None, 'text': value})
        for el in list(tree.iter()):
            if not isinstance(el.tag, str):
                parent = el.getparent()
                if parent is not None: parent.remove(el)
                continue
            tag = el.tag.lower()
            if tag in BLOCKED_TAGS or (tag == 'meta' and (el.get('http-equiv') is not None or el.get('charset') is not None)):
                if tag in ('script','iframe','object','embed','svg','template'):
                    self.issue('active_content_omitted', url, tag)
                el.drop_tree()
                continue
            for attr in list(el.attrib):
                lower = attr.lower()
                if lower.startswith('on') or lower in ('srcdoc','action','formaction','ping','integrity','nonce','crossorigin','referrerpolicy','autoplay','background','manifest','src','srcset','href','poster','xlink:href'):
                    # resource attributes are handled below; stash original only temporarily
                    if lower not in ('src','srcset','href','poster'):
                        del el.attrib[attr]
                elif lower == 'style':
                    el.set(attr, self.css_text(el.get(attr), res.url, path, True))
            if tag == 'style' and el.text:
                el.text = self.css_text(el.text, res.url, path)
            if tag == 'form':
                self.issue('form_disabled', url)
                el.tag = 'div'
                el.attrib.pop('method', None)
                el.set('data-tfv-clone-form', 'disabled')
            if tag in ('input','button','select','textarea'):
                el.set('disabled', 'disabled')
                # Do not keep form field values from a source snapshot.
                el.attrib.pop('value', None)
                if tag == 'textarea': el.text = ''
            if tag == 'a' or tag == 'area':
                href = el.get('href', '')
                if href.startswith('#'):
                    pass
                else:
                    dest = self._ref(res.url, href, self.page_hosts)
                    fragment = urlsplit(href).fragment if dest else ''
                    if dest and not urlsplit(dest).query and not any(part.lower() in {'wp-admin','wp-login.php','wp-json','logout','cart','checkout','my-account'} for part in urlsplit(dest).path.split('/')) and not posixpath.splitext(urlsplit(dest).path)[1].lower() in ('.pdf','.zip','.png','.jpg','.mp4'):
                        self._enqueue(dest)
                        self.links.append((el, path, dest, fragment))
                    el.set('href', '#')
                el.attrib.pop('target', None)
                el.attrib.pop('download', None)
            elif tag == 'link':
                rel = el.get('rel', '').lower().split()
                if not any(r in rel for r in ('stylesheet','icon','apple-touch-icon')):
                    el.drop_tree()
                    continue
                el.set('href', self.asset(res.url, el.get('href',''), path))
            else:
                el.attrib.pop('href', None)
            for attr in ('src','poster'):
                if attr in el.attrib:
                    raw = el.attrib.pop(attr)
                    if attr in RESOURCE_ATTRS.get(tag, ()):
                        el.set(attr, self.asset(res.url, raw, path))
                    else:
                        self.issue('unsupported_media_or_resource', url, tag)
            if 'srcset' in el.attrib:
                original = el.attrib.pop('srcset')
                if tag in ('img','source') and 'data:' not in original.lower():
                    entries = []
                    for part in original.split(',')[:20]:
                        pieces = part.strip().split()
                        if not pieces: continue
                        local = self.asset(res.url,pieces[0],path)
                        if local != 'about:blank' and (len(pieces)==1 or (len(pieces)==2 and pieces[1][:-1].replace('.','',1).isdigit() and pieces[1][-1] in 'wx')):
                            entries.append(' '.join([local]+pieces[1:]))
                    if entries: el.set('srcset', ', '.join(entries))
        head = tree.find('head')
        if head is None:
            head = etree.Element('head'); tree.insert(0,head)
        csp = etree.Element('meta', {'http-equiv':'Content-Security-Policy', 'content':"default-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self'; font-src 'self'; media-src 'self'; base-uri 'none'; form-action 'none'; object-src 'none'"})
        head.insert(0,csp)
        head.insert(0,etree.Element('meta', {'charset':'utf-8'}))
        self.pages[url] = {'source':url,'final_url':res.url,'path':path,'title':source_title,'editable_content':content}
        self.trees[url] = (tree, path)

    def run(self) -> dict:
        while self.queue:
            url = self.queue.popleft()
            try:
                self._page(url)
            except (CloneError, etree.ParserError, etree.XMLSyntaxError, ValueError, RecursionError) as exc:
                if url == self.url:
                    raise CloneError('Entry page capture failed: ' + str(exc)) from exc
                self.issue('page_unavailable', url, exc)
        by_final = {p['final_url']: p for p in self.pages.values()}
        for el,path,dest,frag in self.links:
            target = self.pages.get(dest) or by_final.get(dest)
            if target:
                el.set('href',relative_path(path,target['path']) + ('#'+quote(frag,safe='-_.~') if frag else ''))
            else:
                self.issue('uncaptured_link',dest)
        for url,(tree,path) in self.trees.items():
            data = html.tostring(tree, encoding='utf-8', method='html', doctype='<!doctype html>')
            self.files[path] = data
            self.pages[url].update({'sha256':digest(data), 'bytes':len(data)})
            for item in self.pages[url]['editable_content']:
                if item['kind']=='image':
                    entry=self.assets.get(item['source'])
                    item['asset_path']=entry['path'] if entry else None
        manifest = {
            'schema':'tfv.clone-snapshot.v1', 'source':self.url, 'mode':'static_sanitized',
            'pages':list(self.pages.values()), 'assets':[v for v in self.assets.values() if v],
            'issues':self.issues, 'entry':'index.html',
            'limits':vars(self.limits), 'fidelity_verified':False,
            'limitations':['Static server-delivered HTML only. No script execution, dynamic application state, active SVG, external frames, submissions, authentication or server-side code.', 'Cross-host assets and aliases require explicit allowlisting.', 'Editable content is a bounded semantic extraction, not a visual Gutenberg conversion.', 'No WordPress deployment or ownership verification was performed.'],
        }
        self.files['manifest.json'] = json.dumps(manifest,ensure_ascii=False,indent=2).encode()
        if sum(map(len,self.files.values())) > self.limits.total_bytes + 4*1024*1024:
            raise CloneError('Output budget exhausted')
        return manifest

    def write_zip(self, path: Path):
        if 'manifest.json' not in self.files:
            raise CloneError('Capture has not completed')
        # Exclusive output creation prevents accidental replacement.
        with zipfile.ZipFile(path, 'x', compression=zipfile.ZIP_DEFLATED, compresslevel=6) as archive:
            for name,data in sorted(self.files.items()):
                archive.writestr(name,data)


def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('url')
    parser.add_argument('output',type=Path)
    parser.add_argument('--authorized', action='store_true',help='Confirm authority to reproduce the source and assets')
    parser.add_argument('--asset-host', action='append',default=[])
    parser.add_argument('--alias-host',action='append',default=[])
    parser.add_argument('--pages',type=int,default=12)
    args=parser.parse_args()
    try:
        capture=Capture(args.url, authorized=args.authorized, limits=Limits(pages=args.pages),asset_hosts=args.asset_host,aliases=args.alias_host)
        manifest=capture.run()
        capture.write_zip(args.output)
        print(json.dumps({'archive':str(args.output),'pages':len(manifest['pages']),'assets':len(manifest['assets']),'issues':len(manifest['issues']),'fidelity_verified':False}))
    except (CloneError, OSError) as exc:
        parser.exit(1,'Capture refused: '+str(exc)+'\n')

if __name__=='__main__':
    main()
