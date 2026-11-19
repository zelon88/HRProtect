# HRProtect

A self hosted scanner for the files on a server. It reads a folder, has one or more scanners judge every file in it, quarantines or reports what is not clean, & tells you what it did.

HRProtect is built on the [HRProprietary Engine](https://github.com/zelon88/HRProprietary), which it carries a copy of. It uses no cookies, no database & no third party connection, & it sends nothing anywhere.

**This is v0.0.6, an early build, on the HRProprietary Engine v4.2.5.** It is a command line program that root runs. It has no web interface, does not watch a server while it runs, & has not yet been run on a host with systemd. Read `Documentation/ABOUT_SCANNING.txt` before you rely on it.

## What it does

| Command | What it does |
| --- | --- |
| `--app-scan PATH [SCANNER]` | Scans a file or a folder. `SCANNER` is `scancore`, `clamav`, or `all`. |
| `--app-scan PATH [SCANNER] --detach` | Runs the same scan in the background, with a log of its own, & returns. |
| `--app-scan-status` | Says whether a scan is running & how far it is, or how the last one ended. |
| `--app-scan-stop [ID]` | Asks the scan that is running to stop. It writes its report first. |
| `--app-quarantine [ID]` | Lists what is quarantined, or shows everything known about one file. |
| `--app-restore ID [FOLDER]` | Puts a quarantined file back, where it was or in `FOLDER`. |
| `--app-purge ID` | Removes a quarantined file for good. It asks first. |
| `--app-events [DAYS] [SEVERITY]` | Lists what the event record holds for the last day, or the last `DAYS`, oldest first. |
| `--app-event ID` | Shows everything one event holds, as JSON. |
| `--app-coverage [--probe]` | Says which parts of HRProtect are watching & which are not. `--probe` also tries each one. |

Every one of them is root's alone. `-h` lists the rest, which are the Engine's.

A scan never deletes a file. A file a scanner calls infected is moved into a folder only root can open, with a record of where it came from, who owned it & what its mode was, so it can be put back exactly.

From v0.0.3 what HRProtect does & finds is also kept in an event record, one line of JSON for each event, in a folder only root can open. A scan that began or ended, each file found infected or suspicious, & a quarantined file put back or removed is each an event. No event is changed or removed. `--Record Events--` in config.php switches the record off, & a scan runs the same without it.

From v0.0.4 a scanner that is not working is set aside by a scan. A scanner that leaves three files in a row unfinished is handed a file of HRProtect's own, & one that cannot judge that file is not run again in that scan. What the other scanners call clean after that is counted as judged by fewer scanners & never as clean, & a scan that found nothing then exits 3. A scan whose only scanner is set aside stops, with error 50006.

From v0.0.5 HRProtect says which of its parts are watching. `--app-coverage` lists each scanner, the quarantine & the Event Core, says where each stands & why, & exits 0 only where every part that is switched on is ready. A part is ready, off, detached, refused or unable. `--probe` hands each scanner a file of HRProtect's own & loads the code of the quarantine, so a scanner that is installed & judges nothing is found before a scan depends on it. Every scan keeps the same answer in its report, & says in a note where a part that was expected was not watching.

From v0.0.6 a file that is copied back out of the quarantine is held to the length of the file kept. A copy that comes out shorter is removed again, & the file stays in the quarantine. Until then a read that failed partway was taken for the end of the file, so a short copy was called put back & what the quarantine kept was removed. The Quarantine pipeline is v0.0.3.

## How a scan is kept safe

- **No scanner is shown a file where it lives.** Root reads each file & hands the scanner a copy, in a sandbox that holds that batch of copies & nothing else. A scanner parses hostile files, so it is assumed to be exploitable.
- **A scanner is handed nothing of root's.** It reads from nothing, prints to a pipe, & is handed no file root holds open, so it cannot write to a log or a lock.
- **A file is judged alone before anything is done to it.** A batch that is not clean is halved until each file in it has been handed to a scanner by itself. Nothing a scanner prints is read to find out which file it meant.
- **Root is never led by a link.** A folder another account owns is entered one name at a time, & a link is refused rather than followed.
- **What you type is sanitized, & never changed.** A path is accepted whole or refused whole, so a scan never reads a file you did not name. A path holding a control character, or one PHP would open as a stream such as `phar://`, is refused.
- **What could not be read is never called clean.** It is reported as not read, & the exit status says so.
- **A scan that is stopped stops itself.** Asked to stop, or sent `TERM` or Ctrl+C, it finishes the file it is on, removes what it had read, writes its report & calls nothing clean that no scanner judged.

## Exit status of a scan

| Status | Meaning |
| --- | --- |
| `0` | Everything was read & nothing was found. |
| `1` | Something infected or suspicious was found. |
| `2` | The command could not run as it was given. |
| `3` | Nothing was found, & not everything was read in full & judged by every scanner asked for. A scan that was stopped, or that set a scanner aside, ends this way. |

With `--detach` the status is that of starting the scan: `0` where it began, `2` where it did not. `--app-scan-status` shows what the scan itself ended with.

## Installing it

HRProtect needs PHP 8 on the command line & Bubblewrap. ScanCore is bundled. ClamAV is optional. A scan in the background needs `setsid`, & a scan answers a signal to end where PHP has `pcntl`.

```
sudo php protectCore.php -fp        # Installs it into /DATA/HRProtect/Application & makes its folders.
php protectCore.php -v              # Says what this installation has & what it lacks.
sudo php protectCore.php --app-scan /srv/uploads
sudo php protectCore.php --app-scan / --detach    # A long scan, in the background.
sudo php protectCore.php --app-scan-status
sudo php protectCore.php --app-events 7 high      # What the last seven days hold that is high or critical.
sudo php protectCore.php --app-coverage --probe   # Which parts are watching, with each one tried.
```

`-fp` is the Engine's installer. It also publishes a loader under the web server's document root & writes an Apache & a PHP configuration, as it does for every application built on the Engine. HRProtect answers a browser with one sentence. `Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt` says more about that.

v0.0.3 adds one setting, `--Record Events--`. An installation that keeps its own config.php runs `sudo php protectCore.php --config --repair` & then `-fp`. Until it is repaired HRProtect stops with error 28000, which says so. `-fp` run from a whole new tree installs the config.php that tree carries, which is the one HRProtect ships with.

## Where to read more

| Document | What it covers |
| --- | --- |
| `Documentation/ABOUT_SCANNING.txt` | How a scan reads & judges files, runs in the background & is stopped, & what it does not do. |
| `Documentation/ABOUT_QUARANTINE.txt` | How a file is quarantined & put back. |
| `Documentation/ABOUT_EVENTS.txt` | The record of what HRProtect did & found, the Event Core that keeps it, & how to read it. |
| `Documentation/ABOUT_COVERAGE.txt` | Which parts are watching, how that is learned & what `--probe` adds. |
| `Documentation/ABOUT_COMMAND_LINE_ARGUMENTS.txt` | Every command, the Engine's & HRProtect's own. |
| `Documentation/ERROR_DESCRIPTIONS.txt` | Every numbered error & every warning, its cause & its fix. |
| `Documentation/CHANGELOG.txt` | What changed & when. |
| `Documentation/DEVELOPMENT_NOTES.txt` | Why each part is shaped the way it is, & what came before. |
| `Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt` | What this application changed in the Engine & why. |
| `Documentation/CODING_CONVENTIONS.txt` | The conventions this codebase follows. |

## License

GNU GPLv3. Copyright Justin Grimes, [www.github.com/zelon88](https://www.github.com/zelon88).
