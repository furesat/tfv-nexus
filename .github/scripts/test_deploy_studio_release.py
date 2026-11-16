"""Offline unit tests for the release ZIP handoff client."""
import hashlib
import importlib.util
import tempfile
import unittest
import zipfile
from pathlib import Path

SCRIPT = Path(__file__).with_name("deploy-studio-release.py")
spec = importlib.util.spec_from_file_location("release_deployer", SCRIPT)
deployer = importlib.util.module_from_spec(spec)
spec.loader.exec_module(deployer)


class ReleaseClientTest(unittest.TestCase):
    def test_exact_origin_and_private_one_use_endpoint(self):
        root = "https://tfvtech.art"
        good = root + "/wp-json/tfv-nexus-deploy/v1/upload/" + "a" * 32 + "?key=one-time"
        deployer.require_upload_url(good, root)
        for bad in (
            "http://tfvtech.art/wp-json/tfv-nexus-deploy/v1/upload/" + "a" * 32 + "?key=one-time",
            "https://tfvtech.art.evil.test/wp-json/tfv-nexus-deploy/v1/upload/" + "a" * 32 + "?key=one-time",
            "https://tfvtech.art@evil.test/wp-json/tfv-nexus-deploy/v1/upload/" + "a" * 32 + "?key=one-time",
            "https://tfvtech.art/elsewhere?key=one-time",
            good + "#fragment",
        ):
            with self.subTest(bad=bad), self.assertRaises(RuntimeError):
                deployer.require_upload_url(bad, root)

    def test_release_version_and_checksum_are_pinned(self):
        with tempfile.TemporaryDirectory() as tmp:
            archive = Path(tmp) / "tfv-dynamic-studio.zip"
            main = (
                "<?php\n/**\n * Version: 0.24.0-rc4\n */\n"
                "define( 'TFV_STUDIO_VERSION', '0.24.0-rc4' );\n"
            )
            with zipfile.ZipFile(archive, "w") as z:
                z.writestr("tfv-dynamic-studio/tfv-dynamic-studio.php", main)
                z.writestr("tfv-dynamic-studio/includes/network/class-plugin-installer.php", "fixture")
                z.writestr("tfv-dynamic-studio/includes/native/class-package-stager.php", "fixture")
            sha = hashlib.sha256(archive.read_bytes()).hexdigest()
            checksum = archive.with_name(archive.name + ".sha256")
            checksum.write_text(sha + "  tfv-dynamic-studio.zip\n")
            self.assertEqual(deployer.zip_identity(archive, "0.24.0-rc4")[1], sha)
            with self.assertRaises(RuntimeError):
                deployer.zip_identity(archive, "0.24.0-rc5")
            checksum.write_text("0" * 64)
            with self.assertRaises(RuntimeError):
                deployer.zip_identity(archive, "0.24.0-rc4")


if __name__ == "__main__":
    unittest.main()
