#!/usr/bin/env python3
"""Deploy a checked, tagged TFV Studio release through the native WordPress installer.

No generic shell, WP-CLI, public ZIP, or Easy MCP AI is involved.
The server independently verifies SHA-256, ZIP tree, version, backups and rollback.
"""
import base64
import hashlib
import hmac
import json
import os
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
import zipfile
from pathlib import Path

API = "/wp-json/tfv-nexus-deploy/v1"
MAX_ZIP_BYTES = 32 * 1024 * 1024


class NoRedirects(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


HTTP = urllib.request.build_opener(NoRedirects)


def ensure(condition, message):
    if not condition:
        raise RuntimeError(message)


def configuration():
    keys = ("TFV_WP_URL", "TFV_WP_USER", "TFV_WP_APP_PASSWORD", "TFV_CI_SIGNING_KEY")
    settings = {key: os.environ.get(key, "") for key in keys}
    for key, value in settings.items():
        ensure(bool(value), "Missing GitHub Environment setting: " + key)
    ensure(len(settings["TFV_CI_SIGNING_KEY"]) >= 32, "CI signing key must be at least 32 characters")
    site = settings["TFV_WP_URL"].rstrip("/")
    parsed = urllib.parse.urlsplit(site)
    ensure(
        parsed.scheme == "https" and bool(parsed.hostname) and parsed.port is None
        and parsed.username is None and parsed.password is None
        and parsed.path in ("", "/") and not parsed.query and not parsed.fragment,
        "TFV_WP_URL must be an HTTPS origin without path or credentials",
    )
    settings["base"] = site
    settings["auth"] = "Basic " + base64.b64encode(
        (settings["TFV_WP_USER"] + ":" + settings["TFV_WP_APP_PASSWORD"]).encode()
    ).decode()
    return settings


def read_json(url, settings, method="GET", payload=None, authenticated=False, extra_headers=None):
    body = None if payload is None else json.dumps(payload, separators=(",", ":")).encode("utf-8")
    headers = {"Accept": "application/json"}
    if body is not None:
        headers["Content-Type"] = "application/json"
    if authenticated:
        headers["Authorization"] = settings["auth"]
    if extra_headers:
        headers.update(extra_headers)
    return request(url, method, body, headers)


def request(url, method, body, headers):
    req = urllib.request.Request(url, data=body, headers=headers, method=method)
    try:
        with HTTP.open(req, timeout=90) as response:
            ensure(response.status in (200, 201), "Unexpected WordPress response status")
            raw = response.read(1024 * 1024)
            result = json.loads(raw)
            ensure(isinstance(result, dict), "WordPress response is not a JSON object")
            return result
    except urllib.error.HTTPError as error:
        try:
            failure = json.loads(error.read(4096))
            message = str(failure.get("message", "request rejected"))[:180]
        except (ValueError, AttributeError):
            message = "request rejected"
        raise RuntimeError("WordPress returned HTTP %s: %s" % (error.code, message)) from None


def zip_identity(path, version):
    data = path.read_bytes()
    ensure(100 < len(data) <= MAX_ZIP_BYTES, "Package is empty or exceeds 32 MiB")
    sha = hashlib.sha256(data).hexdigest()
    checkfile = path.with_name(path.name + ".sha256")
    ensure(checkfile.is_file(), "Missing package checksum file")
    recorded = checkfile.read_text().split()[0].lower()
    ensure(hmac.compare_digest(recorded, sha), "Packaged SHA-256 does not match checksum file")
    with zipfile.ZipFile(path) as archive:
        members = archive.namelist()
        ensure(
            3 <= len(members) <= 3000 and
            all(n.startswith("tfv-dynamic-studio/") and ".." not in n.split("/") for n in members),
            "Unsafe ZIP layout",
        )
        main = archive.read("tfv-dynamic-studio/tfv-dynamic-studio.php").decode("utf-8")
        ensure("tfv-dynamic-studio/includes/network/class-plugin-installer.php" in members, "Missing native installer")
        ensure("tfv-dynamic-studio/includes/native/class-package-stager.php" in members, "Missing native staging")
        match = re.search(r"^\s*\*\s*Version:\s*([^\s]+)", main, re.M)
        ensure(match and match.group(1) == version, "ZIP version must match published release tag")
        ensure(
            re.search(r"define\s*\(\s*['\"]TFV_STUDIO_VERSION['\"]\s*,\s*['\"]" +
                      re.escape(version) + r"['\"]\s*\)", main),
            "Bootstrapped Studio version disagrees with release tag",
        )
    return data, sha


def require_upload_url(url, base):
    source = urllib.parse.urlsplit(base)
    target = urllib.parse.urlsplit(url)
    ensure(
        target.scheme == "https" and target.hostname == source.hostname and target.port is None
        and target.username is None and target.password is None and not target.fragment
        and re.fullmatch(r"/wp-json/tfv-nexus-deploy/v1/upload/[a-f0-9]{32}", target.path)
        and len(urllib.parse.parse_qs(target.query).get("key", [])) == 1,
        "WordPress returned an unsafe staging URL",
    )


def deploy(settings, path, version):
    data, sha = zip_identity(path, version)
    base = settings["base"]
    before = read_json(base + API + "/health", settings)
    ensure(bool(before.get("network_active")), "Studio must already be network active")
    ensure(before.get("version") != version, "This version is already installed")
    print("Validated release %s, SHA-256 %s, live %s" % (version, sha, before.get("version")), flush=True)

    ticket = read_json(
        base + API + "/stage-package",
        settings,
        method="POST",
        payload={"sha256": sha, "expected_version": version},
        authenticated=True,
    )
    ensure(
        ticket.get("sha256") == sha and ticket.get("expected_version") == version
        and ticket.get("method") == "POST", "Unexpected staging ticket identity",
    )
    transfer = ticket.get("upload_url", "")
    require_upload_url(transfer, base)
    print("Private one-use upload ticket issued", flush=True)

    preview = request(
        transfer, "POST", data, {"Content-Type": "application/zip", "Accept": "application/json"}
    )
    ensure(
        preview.get("ready") is True and preview.get("zip_sha256") == sha
        and preview.get("expected_version") == version and
        preview.get("current_version") == before.get("version") and
        preview.get("network_active") is True,
        "Private upload did not produce the exact verified preview",
    )
    token = preview.get("preview_token", "")
    confirm = preview.get("confirmation", "")
    ensure(
        re.fullmatch(r"[a-f0-9]{48}", token) and confirm == "INSTALL TFV STUDIO " + version,
        "Invalid one-use installation preview",
    )
    print("Verified private deployment preview; requesting signed release installation", flush=True)

    timestamp = str(int(time.time()))
    signed = "\n".join(("tfv-nexus-ci-release-v1", timestamp, version, sha, token)).encode()
    signature = hmac.new(
        settings["TFV_CI_SIGNING_KEY"].encode(), signed, hashlib.sha256
    ).hexdigest()
    installed = read_json(
        base + API + "/install-plugin", settings, method="POST",
        payload={"preview_token": token, "confirmation": confirm, "force": True},
        authenticated=True,
        extra_headers={"X-TFV-Deploy-Timestamp": timestamp, "X-TFV-Deploy-Signature": signature},
    )
    ensure(
        installed.get("installed") is True
        and installed.get("version") == version
        and installed.get("zip_sha256") == sha
        and installed.get("network_active") is True
        and bool(installed.get("backup_id"))
        and bool(installed.get("backup_sha256")),
        "Installer did not confirm version, integrity, network activation and backup",
    )
    healthy = False
    for _ in range(6):
        try:
            state = read_json(base + API + "/health", settings)
            if state.get("version") == version and state.get("network_active") is True:
                healthy = True
                break
        except Exception:
            pass
        time.sleep(2)
    ensure(healthy, "Post-install network health probe did not confirm the installed version")
    print(
        "DEPLOYED %s, SHA-256 %s, network active; rollback backup ID %s" %
        (version, sha, installed["backup_id"]),
        flush=True,
    )


if __name__ == "__main__":
    try:
        ensure(len(sys.argv) == 2, "Usage: deploy-studio-release.py <zip-path>")
        tag = os.environ.get("GITHUB_REF_NAME", "")
        ensure(re.fullmatch(r"v\d+\.\d+\.\d+(?:[-.][0-9A-Za-z.-]+)?", tag), "Release tag must be vMAJOR.MINOR.PATCH")
        ensure(os.environ.get("GITHUB_REF_TYPE") == "tag", "Only signed release tag workflow is allowed")
        deploy(configuration(), Path(sys.argv[1]), tag[1:])
    except Exception as exc:
        print("RELEASE DEPLOYMENT STOPPED: " + str(exc), file=sys.stderr)
        sys.exit(1)
