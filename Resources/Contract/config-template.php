<?php
// / -----------------------------------------------------------------------------------
// / This is HRProtect's half of the configuration template, & everything below the marker is a
// / real config.php at default values. Not a description of one.
// / It holds the header & the guard a config.php opens with, $ConfigVersion & every setting only
// / HRProtect reads. Every setting the kernel or the Engine reads is the Engine's, in its half,
// / Resources/Engine/config-template.php, & config.php is written from both halves.
// / The kernel reads the names in both to know which settings config.php must hold & which become
// / globals, so no list of them is kept anywhere else. See configurationTemplatePaths() in
// / Resources/Kernel/kernel.php.
// / A missing config.php is written from them, with the Engine's settings first in each section the
// / two share. A repair adds whatever either holds that a live configuration lacks.
// / An operator's value is never replaced by a default here.
// / Adding a setting to this application means adding it here & to applicationConfigModel() in
// / protectCore.php, & raising $ConfigVersion below & $RequiredConfigVersion in protectCore.php.
// / Resources/config.php is what --config --repair writes from both halves.
// / Everything below the marker is copied verbatim, including the header & the guard, because a
// / generated configuration needs both. This note is not copied, because a generated
// / configuration is not a template & should not claim to be.
// / -----------------------------------------------------------------------------------

// / Copy from here down.
// / This file is generated from Resources/Contract/config-template.php & Resources/Engine/config-template.php. Edit the values below, never the structure.
// / A repair adds whatever either template holds & keeps every value set here. A structural edit is lost when the file is generated again.
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProtect, Copyright on 11/16/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application Information ...
// / This application scans the files on a server for threats, reports what it finds
// / & keeps what it is told to keep in a quarantine only root can open.
// /
// / File Information ...
// / v0.0.8.
// / This file contains the configuration information for HRProtect.
// / Fill out this file completely & accurately before running the application.
// / Serious filesystem damage could occur from incorrect directory settings.
// / Be careful to preserve all syntax & formatting.
// /
// / Hardware Requirements ...
// / This application requires at least a Raspberry Pi Model B+ or greater.
// / This application will run on just about any x86 or x64 computer.
// /
// / Dependency Requirements ...
// / The authoritative list of dependencies is Resources/Engine/depends.php & Resources/Contract/depends.php, the Engine's half & the application's, & nothing else.
// / Run  php protectCore.php -v  to see what this installation has.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Refuse direct execution. This file is a component & has no standalone context.
// / This halt cannot use quickDie. Reaching this line means protectCore.php was never
// / loaded, so quickDie is not defined & calling it would replace a clear refusal with an
// / undefined function error.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRProtect-2: This file cannot process your request! Please submit your request to protectCore.php instead!'.PHP_EOL);
// / -----------------------------------------------------------------------------------

// / ------------------------------
// /  --Config Version--
// /   The version of HRProtect in which this config file last gained or lost a setting.
// /   The core refuses to run against a config file that is missing settings it requires.
// /   Do not change this value by hand. An update & --config --repair keep it current.
$ConfigVersion = 'v0.0.8';
// / ------------------------------

// / ------------------------------
// / ---Security Informations---
// /
// /  --Infected File Action--
// /   What a scan does with a file a scanner calls infected.
// /   A file is infected when a scanner matched it exactly, as a hash or a high confidence definition does.
// /   If set to 'quarantine', the file is moved into the Quarantine folder of the data location, which only root can open.
// /   If set to 'report', the file is left where it is & named in the report.
// /   A quarantined file can be put back with  --app-restore  & nothing is ever deleted by a scan.
// /   A file that cannot be moved safely is left where it is, & the report says why.
// /   Valid options are 'quarantine' or 'report'.
// /   Default is 'quarantine'.
$InfectedFileAction = 'quarantine';
// /  --Suspicious File Action--
// /   What a scan does with a file a scanner calls suspicious.
// /   A file is suspicious when a heuristic matched it, such as a pattern in its name or its contents.
// /   A heuristic is wrong more often than a hash, so the default leaves the file where it is.
// /   If set to 'quarantine', the file is moved into the Quarantine folder of the data location.
// /   If set to 'report', the file is left where it is & named in the report.
// /   Valid options are 'quarantine' or 'report'.
// /   Default is 'report'.
$SuspiciousFileAction = 'report';
// /  --Maximum Scan Findings--
// /   The most files one scan names as infected, suspicious or incomplete before it stops.
// /   Every finding is held in memory until the report is written, so a folder holding a million
// /   infected files would otherwise exhaust it.
// /   A file a scan could not read counts as a finding too. A scan that reaches this stops there, says so & exits with a status that says it did not finish.
// /   Valid options are any whole number from 1 upward.
// /   Default is 1000.
$MaxScanFindings = 1000;
// /  --Scan Batch Files--
// /   The most files a scan reads before it hands them to the scanners.
// /   A scan copies each file into its own folder in the data location & hands the scanners a batch of copies at a time.
// /   A batch every scanner calls clean costs one run of each scanner, so a larger batch scans a clean disk faster.
// /   A batch that is not clean is halved until each file in it has been judged alone, so a larger batch costs more runs for each file found.
// /   Valid options are any whole number from 1 upward.
// /   Default is 500.
$ScanBatchFiles = 500;
// /  --Scan Batch Size--
// /   The most bytes a scan reads before it hands them to the scanners.
// /   A batch is handed over as soon as it holds --Scan Batch Files-- files or this many bytes, whichever comes first.
// /   The Scans folder of the data location needs this much room, & as much again as the largest file to be scanned.
// /   A file larger than this is a batch by itself, & a file there is no room for is reported as not read.
// /   Default is 268435456.
$ScanBatchSize = 268435456;
// /  --ScanCore Memory Limit--
// /   The number of bytes of memory ScanCore is allowed to allocate to large files.
// /   Files larger than this limit are read in chunks sized by the --ScanCore Chunk Size-- config entry.
// /   Default is 268435456.
$ScanCoreMemoryLimit = 268435456;
// /  --ScanCore Chunk Size--
// /   The number of bytes ScanCore reads at a time from a file larger than its memory limit.
// /   Keep this at a quarter of the memory limit or less. ScanCore holds about three chunks
// /   in memory at once, so a larger chunk exhausts the memory limit on any file bigger than
// /   one chunk. A larger value is reduced to a quarter at scan time & a warning is logged.
// /   Default is 67108864.
$ScanCoreChunkSize = 67108864;
// /  --ScanCore Debug Mode--
// /   Has ScanCore write every step it takes to the log of a scan.
// /   A scan of a whole disk with this set to TRUE writes gigabytes of log & runs slower.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$ScanCoreDebug = FALSE;
// /  --ScanCore Enhanced Verbosity--
// /   Has ScanCore name every file it scans on its console as it scans it.
// /   A scan of a whole disk with this set to TRUE holds a line for every file in memory.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$ScanCoreVerbose = FALSE;
// /  --Scheduled Scan Paths--
// /   The files & folders HRProtect scans on a schedule, as absolute paths with a comma between them.
// /   An example is '/home, /var/www'. Leave it empty & nothing is scanned on a schedule.
// /   systemd runs the schedule, from a timer HRProtect writes & an administrator enables.
// /     sudo php protectCore.php --setup --install-service
// /     sudo systemctl enable --now hrprotect-scan.timer
// /   The timer runs  --app-scan-scheduled  which scans each path in turn, as  --app-scan  scans it.
// /   A path that holds a comma cannot be named here, & the folder that holds it can.
// /   --app-coverage  says whether the schedule is watching & when it last ran.
// /   A release installed over this one brings its own config.php, so set this again after one.
// /   Default is ''.
$ScheduledScanPaths = '';
// /  --Scheduled Scan Calendar--
// /   When the scan on a schedule runs, as systemd writes a calendar.
// /   Examples are 'daily', 'hourly', 'weekly', 'Sun 03:00' & '*-*-* 02:30:00'.
// /     systemd-analyze calendar 'Sun 03:00'    Says how systemd reads one, & when it next falls.
// /   The timer holds the calendar. After changing it run  -fp  & then  sudo systemctl restart hrprotect-scan.timer
// /   A calendar systemd cannot read falls back to daily, & a warning says so.
// /   Default is 'daily'.
$ScheduledScanCalendar = 'daily';
// /  --Scheduled Coverage Calendar--
// /   When HRProtect looks at which of its own parts are watching, without anybody asking, as systemd writes a calendar.
// /   Examples are 'hourly', 'daily', '*:0/15' & 'Mon..Fri 08:00'.
// /   systemd runs the check, from a timer HRProtect writes & an administrator enables.
// /     sudo php protectCore.php --setup --install-service
// /     sudo systemctl enable --now hrprotect-coverage.timer
// /   The timer runs  --app-coverage-scheduled  which looks as  --app-coverage  does, & hands no scanner a file.
// /   A part that has stopped watching since the last check is a warning & an event, & coverage that is not whole leaves the unit failed.
// /   The timer is the switch. A check that is not enabled is off, &  --app-coverage  says so.
// /   The timer holds the calendar. After changing it run  -fp  & then  sudo systemctl restart hrprotect-coverage.timer
// /   A calendar systemd cannot read falls back to daily, & a warning says so.
// /   Default is 'hourly'.
$ScheduledCoverageCalendar = 'hourly';
// / ------------------------------

// / ------------------------------
// / ---General Information---
// /
// /  --Write Scan Reports--
// /   Whether every scan writes a report into the Reports folder of the data location.
// /   A report names the scan, every file that was not clean, what was done with each & why.
// /   The same report is printed on the terminal whether or not it is written.
// /   Only root can open the Reports folder, because a report names files on this server.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$WriteScanReports = TRUE;
// /  --Record Events--
// /   Whether what HRProtect does & finds is written to the event record, in the Events folder of the data location.
// /   An event is one line of JSON: a scan that began or ended, a file that was found, a quarantined file put back or removed.
// /   A scan reads, judges, quarantines & reports the same whether this is TRUE or FALSE.
// /   Only root can open the Events folder, because an event names files on this server.
// /   See Documentation/ABOUT_EVENTS.txt.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$RecordEvents = TRUE;
// / ------------------------------
