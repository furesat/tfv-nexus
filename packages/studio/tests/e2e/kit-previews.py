"""Check public preview HTTP responses against disposable WordPress only."""
import json
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

base = "http://localhost:8080/"
for attempt in range(30):
    try:
        urllib.request.urlopen(base, timeout=2)
        break
    except OSError:
        time.sleep(1)

kits = json.load(open(sys.argv[1]))
count = 0
for slug, kit in kits.items():
    for page in [None] + kit["pages"]:
        query = {"tfv_kit_preview": slug}
        if page:
            query["tfv_kit_page"] = page["slug"]
        url = base + "?" + urllib.parse.urlencode(query)
        with urllib.request.urlopen(url) as response:
            html = response.read().decode()
            assert response.status == 200, url
            assert response.url == url, "Preview redirected: " + url
            assert "noindex" in response.headers.get("X-Robots-Tag", ""), url
            assert "no-cache" in response.headers.get("Cache-Control", ""), url
            assert 'tfv-kit-preview' in html and '<main id="main">' in html, url
            assert 'tfv_kit_page' in html, "Missing navigation: " + url
            assert 'Fatal error' not in html and 'Warning:' not in html, url
            count += 1

for query in ["tfv_kit_preview=missing", "tfv_kit_preview=agency&tfv_kit_page=missing"]:
    try:
        urllib.request.urlopen(base + "?" + query)
        raise AssertionError("Unknown preview should return 404")
    except urllib.error.HTTPError as error:
        assert error.code == 404
print(f"Verified {count} anonymous preview pages, navigation, headers and 404 responses")
