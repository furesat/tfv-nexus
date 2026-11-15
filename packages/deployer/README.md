# TFV Nexus Deployer 0.1.1

Independent WordPress Multisite plugin. It upgrades ONLY the already installed network-active TFV Dynamic Studio plugin, surviving Studio replacement.

## Installation
Build a ZIP with top-level folder tfv-nexus-deployer and entrypoint tfv-nexus-deployer.php. Upload ONCE in WordPress Network Admin and Network Activate.
WordPress Abilities: tfv-nexus-deploy/preview and tfv-nexus-deploy/install-plugin.
REST fallback: POST /tfv-nexus-deploy/v1/preview and /tfv-nexus-deploy/v1/install-plugin. Reconnect ChatGPT/Easy MCP AI after activation.

## Future Studio update
1. Run full PHP single-site/Multisite, security, PHPCS, JS and editor/browser QA. Keep PR #67 draft until complete.
2. Bump plugin header, constant and readme to a strictly newer version. Use scripts/build-zip.sh to package full Studio.
3. Host ZIP on the same WordPress host or supported GitHub HTTPS URL and calculate its SHA-256.
4. Preview POST: {"url":"https://tfvtech.art/.../tfv-dynamic-studio.zip","sha256":"64 hex digits","expected_version":"0.23.3"}
5. Install POST: {"preview_token":"returned value","confirmation":"INSTALL TFV STUDIO 0.23.3","force":true}
6. Independently verify updated version, SHA-256, network-active, health and other sites. Retain the rollback backup ID.

## Protections
Super Admin + install/update/network-plugin capabilities, HTTPS host allowlist, WordPress safe remote download, exact SHA-256, size and ZIP-entry bounds, fixed Studio slug, strictly increasing version, actor-bound one-use 10-minute preview and explicit confirmation, backup before overwrite and attempted rollback on failed verification.

## Testing limitations
Local PHP syntax passed and 18 unit checks with WordPress/ZipArchive stubs passed. This has NOT passed a real WordPress Multisite integration test, restore drill or live PHP 8.5 validation. Do not assume production deployment safety until validated.
