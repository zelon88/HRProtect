# 🔐 HRProtect Security Policy

HRProtect runs as root and opens files that somebody hostile may have written, which means it is built to be attacked. If you have found a way to make it miss, lie, fall over or be taken over, we want to hear about it.

> [!IMPORTANT]
> **Never report a vulnerability in a public issue, pull request or discussion.** A public report puts every installation at risk before a fix exists. Use the private channel below.

---

## ✅ Supported Versions

Security fixes are made for these two, and nothing else.

| Version | What it is | Supported |
| :--- | :--- | :---: |
| **The latest tagged release** | The newest `vX.Y.Z` tag. | ✅ |
| **Bleeding Edge** | The `main` branch. | ✅ |
| **Any older tagged release** | Fixes are never backported. Update to the latest tagged release to receive them. | ❌ |

---

## 📬 Reporting A Vulnerability

1. Open the **Security** tab of [zelon88/HRProtect](https://github.com/zelon88/HRProtect).
2. Choose **Report a vulnerability**.
3. Describe it in the private advisory that opens. Only the maintainer and you can read it.

**Every report is accepted and read**, whatever its severity, and whether or not it carries a proof of concept.

Every part of this repository is covered: the core, the Engine, the scanner pipelines, the bundled ScanCore, the quarantine, scheduled scans, the tools in `Documentation/Build` and the documentation. A vulnerability in a third party scanner such as ClamAV is covered too when HRProtect is how it is reached. Please report it upstream as well.

### 📝 A useful report says

| | |
| :--- | :--- |
| **Version** | A tag, or a commit on `main`. |
| **Installation** | The output of `php protectCore.php -v`, where there is one. |
| **Configuration** | The settings involved, by their labels in `config.php`. |
| **Reproduction** | The steps, and a proof of concept if you have one. |
| **Impact** | What an attacker gains. |

> [!TIP]
> **Send no live malware.** A file that reproduces a fault in HRProtect is nearly always a harmless one, and the smallest such file is the most useful.

---

## 🔄 How A Report Is Handled

1. The report is acknowledged in its private advisory.
2. It is reproduced against every supported version.
3. A fix is made on Bleeding Edge, and ships in the next tagged release. A fix to the bundled Engine is made in the Engine first.
4. The advisory is published once the fix has shipped. `CHANGELOG.txt` records the fix with the advisory's GHSA number.

Nothing about a vulnerability is made public before it is patched.

---

## 🏆 Credit

**Every reporter is credited publicly once the vulnerability is patched**, in the published advisory and in the changelog, under the name or handle you choose. If you would rather not be named, say so and you will not be.

---

## 🧱 The Security Model

> [!NOTE]
> **Every scanner is sandboxed, and no scanner is shown a file where it lives.** HRProtect runs every scanner inside bubblewrap with no network, and keeps what it quarantines where only root can open it. Filters and lint checks are convenience layers and are never relied on as a boundary.

HRProtect sets no cookie, keeps no database and makes no third party connection unless you ask for one.

A way past a convenience layer is still a vulnerability, and is still credited, even when the sandbox contains it. So is a known threat that a scan calls clean.

| Read more | About |
| :--- | :--- |
| [ABOUT_SCANNING.txt](ABOUT_SCANNING.txt) | How a scan reads a tree and reaches a verdict. |
| [ABOUT_QUARANTINE.txt](ABOUT_QUARANTINE.txt) | How a file is kept where only root can open it. |
| [ABOUT_COVERAGE.txt](ABOUT_COVERAGE.txt) | What a scan covers, and what it does not. |
| [ABOUT_NETWORK_ISOLATION.txt](ABOUT_NETWORK_ISOLATION.txt) | How a scanner is kept off the network. |
| [ABOUT_MANAGED_LOCATIONS.txt](ABOUT_MANAGED_LOCATIONS.txt) | How root is kept from trusting anything the web server account can change. |
| [ABOUT_DEPENDENCIES.txt](ABOUT_DEPENDENCIES.txt) | How every dependency is audited before it is adopted. |

The plain text source of truth for this policy is [SECURITY.txt](SECURITY.txt).
