<?php
// HRProtect v1.0.1 on the HRProprietary Engine v5.1.7. The unit suite of a scan in the background: what a scan writes down,
// how it is asked to stop, what a signal does to one, & how a job is written, taken & run.
// The scanners are stubs, & the worker is started by a stub that runs it at once, in this process.
//
//   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_hrprotect_detach-cli.php /path/to/HRProtect
//
// A scan stages, judges & clears away what it staged, & a job is taken by removing it. Every one of those is the tree's own
// code, lifted as the tree has it, & every file it touches is beneath one of the two scratch folders.
// The suite itself removes nothing. Where a check needs a name gone, or a folder begun again, what was there is set aside
// under another name by the library's setAside().
// It sends itself TERM, INT & HUP, which the scan under test is watching for. It starts sleep three times, to have a process that is
// alive, & itself twice: once to watch a scan & ask it to stop, & once with pcntl_signal() disabled, to see a scan run without it.
// One check makes the other scratch folder, which is a filesystem of its own, read only & then writable again.
// The event record is switched off here, as --Record Events-- FALSE switches it off. Documentation/Build/Tests/test_hrprotect_events-cli.php has it on.
// Every check is the one the suite held before it was moved onto Documentation/Build/Tests/testlib-cli.php. Only where it works has changed.
// Section 10 was added for v0.0.4, with a scanner that is a stub & finishes nothing.
// Section 11 was added for v0.0.5. It runs the tree's own functions of coverage with the real lock & the real scan folder.
// A scan asks which parts are watching as it begins, so the suite stands in for what the Engine would say of the pipelines.
// Section 12 was added after v0.0.6. It holds the checks that changing each line of the functions lifted here, by rule, showed to be missing.
// It lifts four of them a second time, into a namespace, & stands in there for a call each makes, as Documentation/Build/Tests/testlib-cli.php says how.
// Section 14 was added for v0.0.8. It runs --app-coverage-scheduled with every function of coverage real, a real scan beside it & the real lock held.
// Coverage has a row for the check on a schedule from v0.0.8, so every list of rows a check of section 11 expects gained that as well.
// Section 13 was added for v0.0.7. It runs --app-scan-scheduled with the real scan, the real lock & the real folders, asks one scan of a run to stop
// & sends another TERM. Coverage has a row for the schedule from v0.0.7, so every list of rows a check of section 11 expects gained it.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

// The library is the Engine's own, from v0.0.9, & it is the one the tree under test carries, so a suite is held to the Engine it tests.
$treeNamed = isset($argv[1]) ? (string)$argv[1] : '';
if ($treeNamed === '' or !is_file($treeNamed.'/Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Name the tree of HRProtect to test, from the filesystem root. See Documentation/Build/Tests/README_HRPROTECT.txt.'.PHP_EOL); exit(64); }
require $treeNamed.'/Documentation/Build/Tests/testlib-cli.php';

$tree = testTree($treeNamed);
requireContainment();
// Started with a second word, this file scans once & says what happened as JSON. The suite starts itself that way further down.
$childMode = (isset($argv[2]) && $argv[2] === 'report-one-scan');

// What the kernel & protectCore.php would have set before any of these functions ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$LogFile = '';
$RunningAsRoot = TRUE;
$CoreLoaded = TRUE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$InstLoc = $tree;
$RecordEvents = FALSE;
$RequiredEventCoreVersion = '';
$EventCoreState = $EventCoreNotice = '';
$EventRecordFailed = FALSE;

$base = makeFolder(scratchPath($childMode ? 'detach-without-pcntl' : 'detach'), 0755);
$other = makeFolder(otherPath($childMode ? 'detach-without-pcntl' : 'detach'), 0755);
// The kernel writes a file by renaming one it finished, removes a file by unlinking it & removes a tree without following a link.
// A scan clears away what it staged with those, & a worker takes its job by removing it. Each is what is under test, & each is handed paths beneath the scratch folders.
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize', 'sanitizePath', 'printableText', 'pathIsTrustedByRoot', 'findAccountDatabaseEntry', 'identifyRunningAccount', 'folderIsHeldForRoot', 'enterFolderWithoutFollowing', 'writeFileWithoutFollowing', 'openFileWithoutFollowing', 'readFileWithoutFollowing', 'removeFileWithoutFollowing', 'removeTreeWithoutFollowing', 'changeOwnerWithoutFollowing', 'readComponentVersion', 'temporaryPathBeside', 'createFileWithoutFollowing'), array('rename', 'unlink', 'rmdir', 'removeFileWithoutFollowing', 'removeTreeWithoutFollowing'));
// The four functions of the event record are the Engine's from v0.0.9, & are lifted from where they are.
liftFunctions($tree.'/Resources/Engine/engine.php', array('readProcessStartTime', 'managerProcessIsAlive', 'claimPrivateFolder', 'eventCoreStanding', 'loadEventCore', 'noteEvent'), array());
// From v0.0.8. The functions of a check of coverage on a schedule, & the one that prints the parts, which section 14 runs with everything else real.
liftFunctions($tree.'/protectCore.php', array('checkCoverageRow', 'coveragePartIsRecordable', 'saveCoverageRecord', 'readCoverageRecord', 'coverageChanges', 'noteCoverageChange', 'noteCoverageBaseline', 'printCoverageParts', 'runScheduledCoverageCommand'), array());
liftFunctions($tree.'/protectCore.php', array('filesystemKindOf', 'resetScanRecord', 'pipelineShortfall', 'scannerShortfall', 'resolveScanners', 'resolveScanTarget', 'examineScanTarget', 'scanIdentifierIsValid', 'scanWorkerIdentifier', 'currentBootIdentifier', 'saveScanState', 'noteScanProgress', 'readScanState', 'noteScanSignal', 'watchForScanSignals', 'scanShouldStop', 'stagedNameFor', 'recordUnreadPath', 'stageFileForScan', 'recordScanFinding', 'probeScanner', 'noteScannerHealth', 'judgeStagedSet', 'judgeScanBatch', 'walkScanTarget', 'scanExitStatus', 'prepareScanFolders', 'writeScanReport', 'printScanSummary', 'performScan', 'startDetachedScan', 'runScanWorker', 'runScanStatusCommand', 'runScanStopCommand', 'eventPathFields', 'noteScanFailure', 'unkeptPipelineStanding', 'keptPipelineStanding', 'pipelineCoverageRow', 'eventCoreCoverageRow', 'loadCoverageRows', 'probeCoverageRows', 'gatherCoverage', 'coverageShortfall', 'scheduledScanPaths', 'saveScheduleRecord', 'readScheduleRecord', 'scheduleCoverageRow', 'runScheduledScanCommand'), array('rename', 'rmdir', 'unlink', 'removeFileWithoutFollowing', 'removeTreeWithoutFollowing'));

// The stubs. A scanner calls a path infected where a file below it holds EVIL, & may be given something to do while it runs.
$ScannerHook = NULL; $ScannerRuns = 0; $ScannerSaysNothing = FALSE;
function runVirusScan($pathsToScan, $requestedScanner) {
  global $ScannerHook, $ScannerRuns, $ScannerSaysNothing;
  $path = $pathsToScan[0]; $ScannerRuns++;
  if ($ScannerHook !== NULL) call_user_func($ScannerHook, $path);
  if ($ScannerSaysNothing) return array(FALSE, FALSE, array(), $requestedScanner, array());
  // From v0.0.4. dead leaves everything it is handed unfinished, the file of this application's own included.
  if ($requestedScanner === 'dead') return array(TRUE, FALSE, array(), 'dead', array($path => array('Verdict' => 'incomplete', 'Lines' => array())));
  $files = is_dir($path) ? iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)), FALSE) : array($path);
  $verdict = 'clean'; foreach ($files as $file) if (strpos((string)@file_get_contents((string)$file), 'EVIL') !== FALSE) $verdict = 'infected';
  return array(TRUE, $verdict === 'infected', array(), $requestedScanner, array($path => array('Verdict' => $verdict, 'Lines' => array()))); }
function scannerPipelineFolder($name) { return $name === 'alpha' ? 'Alpha' : ''; }
// What the Engine would say of the timer of the scan on a schedule, from v0.0.7. It answers what a check set, & systemd is not running until one says it is.
$TimerState = array(FALSE, array('Installed' => FALSE, 'Enabled' => FALSE, 'Active' => FALSE, 'Next' => ''));
// From v0.0.8 the check of coverage has a timer as well. Whether systemd could be asked is one answer for both, & the timer of the check is what a check set.
$checkNotInstalled = array('Installed' => FALSE, 'Enabled' => FALSE, 'Active' => FALSE, 'Next' => ''); $CheckTimer = $checkNotInstalled;
function applicationTimerState($timerKey) { global $TimerState, $CheckTimer; return ($timerKey === 'coverage') ? array($TimerState[0], $CheckTimer) : $TimerState; }
function engineApplicationSlug() { return 'hrprotect'; }
function scannerIsInstalled($name) { return $name === 'alpha'; }
function engineApplicationEntryPoint() { return 'protectCore.php'; }
// What the Engine would say of the pipelines, which a scan asks from v0.0.5. The contract accepts what a check names, every tool is installed, & a pipeline's code loads.
$AcceptedPipelines = array('Alpha' => 'v1.0');
function getAcceptedPipelines() { global $AcceptedPipelines; return $AcceptedPipelines; }
// From v0.0.9 a row asks the Engine whether it offers a pipeline, which answers for its tools & its approvals, as Documentation/Build/Tests/test_hrprotect_coverage-cli.php holds.
function pipelineMayBeOffered($folder) { return array(TRUE, array(), array(), TRUE); }
function loadPipelineCore($folder) { return array(TRUE, 'operateOn'.$folder); }
// The worker. What it would be started with is kept, & so is what its job held. As a test asks, it is run at once, cannot be started,
// never takes its job, takes its job & does nothing, or takes its job while another scan is running.
$WorkerCalls = array(); $WorkerJobs = array(); $WorkerMode = 'run'; $WorkerStatus = NULL;
function startApplicationWorker($applicationArgument, $workerValue) {
  global $WorkerCalls, $WorkerJobs, $WorkerMode, $WorkerStatus, $ScanWorkLoc, $ScanStateFile, $good;
  $WorkerJobs[] = (string)@file_get_contents($ScanWorkLoc.'/job-'.$workerValue.'.json');
  $WorkerCalls[] = array($applicationArgument, $workerValue, file_exists($ScanWorkLoc.'/job-'.$workerValue.'.json') ? substr(sprintf('%o', fileperms($ScanWorkLoc.'/job-'.$workerValue.'.json')), -4) : 'no job');
  if ($WorkerMode === 'refuse') return array(FALSE, 'setsid could not be found.');
  if ($WorkerMode === 'run') { ob_start(); $WorkerStatus = runScanWorker($workerValue); ob_end_clean(); }
  if ($WorkerMode === 'take' or $WorkerMode === 'take while another runs') vanish($ScanWorkLoc.'/job-'.$workerValue.'.json');
  if ($WorkerMode === 'take while another runs') file_put_contents($ScanStateFile, json_encode(array_merge($good, array('Phase' => 'running', 'Pid' => getmypid(), 'ProcessStartTime' => readProcessStartTime(getmypid())))));
  return array(TRUE, ''); }
$Pipelines = array('Alpha' => array('Kind' => 'scanner', 'Family' => 'Alpha'));
$DefaultVirusScanner = 'alpha';
$KernelFilesystems = array('proc', 'sysfs', 'devtmpfs', 'devpts', 'cgroup2');
$FileActions = array('quarantine', 'report'); $InfectedFileAction = 'report'; $SuspiciousFileAction = 'report';
$MaxScanFindings = 1000; $ScanBreakerLimit = 3; $ScanBatchFiles = 5; $ScanBatchSize = 268435456; $WriteScanReports = TRUE; $EngineApplicationVersion = '0.0.2'; $LogFile = '/nowhere/test.log';
$ScanStartWait = 1; $ScanStopWait = 4;

// Begins a folder again. What was there is set aside, & nothing is removed.
function fresh($path, $mode = 0755) { mustBeScratch($path); clearstatcache(TRUE); if (file_exists($path) or is_link($path)) setAside($path); mkdir($path, $mode, TRUE); chmod($path, $mode); }
// Makes a name vanish. What it named is set aside, & nothing is removed.
function vanish($path) { mustBeScratch($path); clearstatcache(TRUE); if (file_exists($path) or is_link($path)) setAside($path); }
function quiet($callable) { global $TestLog; $TestLog = array(); $arguments = func_get_args(); array_shift($arguments); ob_start(); $result = call_user_func_array($callable, $arguments); $printed = (string)ob_get_clean(); return array($result, $printed); }
function logged($pattern) { global $TestLog; return count(preg_grep($pattern, $TestLog)); }
fresh($base);
$QuarantineLoc = $base.'/Quarantine'; $ReportLoc = $base.'/Reports'; $ScanWorkLoc = $base.'/Scans'; $EventLoc = $base.'/Events';
fresh($QuarantineLoc, 0700); fresh($ReportLoc, 0700); fresh($ScanWorkLoc, 0700);
$ScanStageDir = $ScanScratchDir = ''; $ScanStateFile = $ScanWorkLoc.'/scan.state'; $ScanStopFile = $ScanWorkLoc.'/scan.stop';
// Where a run on a schedule is written down, & what it scans, from v0.0.7. No path is set, as HRProtect is shipped.
$ScheduleStateFile = $ScanWorkLoc.'/schedule.state'; $ScheduledScanPaths = '';
// Where a check of coverage on a schedule writes down what it saw, from v0.0.8.
$CoverageStateFile = $ScanWorkLoc.'/coverage.state';
$home = $base.'/home'; fresh($home); mkdir($home.'/sub');
for ($i = 1; $i <= 12; $i++) file_put_contents($home.($i > 8 ? '/sub' : '').'/f'.$i.'.txt', 'clean '.$i);
$start = getcwd();
// Started with a second word, this file scans once & says what happened as JSON. The suite starts itself that way below with pcntl_signal() disabled, to see a scan run without it.
if ($childMode) {
  list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
  print(json_encode(array('Status' => $status, 'HasSignalFunction' => function_exists('pcntl_signal'), 'Watched' => $ScanSignalsWatched, 'Log' => $TestLog)));
  exit(0); }

// 1. The name of a scan.
check('an identifier is a date, a time & twelve hexadecimal digits', scanIdentifierIsValid('20261116-120000-0123456789ab') && !scanIdentifierIsValid("20261116-120000-0123456789ab\n") && !scanIdentifierIsValid('20261116-120000-0123456789AB') && !scanIdentifierIsValid('20261116-120000-0123456789a') && !scanIdentifierIsValid('../../etc/passwd') && !scanIdentifierIsValid('') && !scanIdentifierIsValid(NULL) && !scanIdentifierIsValid(array('20261116-120000-0123456789ab')));

// 1b. Only a command line that starts a worker names one, & only by an identifier.
function workerNamedBy($arguments, $fromCommandLine) { global $RunningFromCLI; $_SERVER['argv'] = $arguments; $RunningFromCLI = $fromCommandLine; return scanWorkerIdentifier(); }
check('a worker is named by the identifier it was started with', workerNamedBy(array('protectCore.php', '--app-scan-worker', '20261116-120000-0123456789ab'), TRUE) === '20261116-120000-0123456789ab' && workerNamedBy(array('protectCore.php', '--APP-SCAN-WORKER', '20261116-120000-0123456789ab'), TRUE) === '20261116-120000-0123456789ab');
check('no other command names a worker', workerNamedBy(array('protectCore.php', '--app-scan', '20261116-120000-0123456789ab'), TRUE) === '' && workerNamedBy(array('protectCore.php', '--app-scan-worker'), TRUE) === '' && workerNamedBy(array('protectCore.php'), TRUE) === '' && workerNamedBy(array('protectCore.php', '-v', '--app-scan-worker'), TRUE) === '');
check('a command that sanitize() would have to change names no worker', workerNamedBy(array('protectCore.php', '--app-scan-worker.php', '20261116-120000-0123456789ab'), TRUE) === '' && workerNamedBy(array('protectCore.php', 'app-scan-worker', '20261116-120000-0123456789ab'), TRUE) === '' && workerNamedBy(array('protectCore.php', '--app-scan-worker;', '20261116-120000-0123456789ab'), TRUE) === '' && workerNamedBy(array('protectCore.php', ' --app-scan-worker ', '20261116-120000-0123456789ab'), TRUE) === '20261116-120000-0123456789ab');
check('nothing but an identifier names a worker', workerNamedBy(array('protectCore.php', '--app-scan-worker', '../../etc/passwd'), TRUE) === '' && workerNamedBy(array('protectCore.php', '--app-scan-worker', 'anything'), TRUE) === '' && workerNamedBy(array('protectCore.php', '--app-scan-worker', array('x')), TRUE) === '');
check('a web request names no worker, whatever it carries', workerNamedBy(array('protectCore.php', '--app-scan-worker', '20261116-120000-0123456789ab'), FALSE) === '');
$RunningFromCLI = TRUE; $_SERVER['argv'] = $argv;

// 2. A path that was resolved already is examined, & is not resolved again.
symlink($home, $base.'/home-link'); posix_mkfifo($base.'/fifo', 0644);
check('a folder & a file can be scanned', examineScanTarget($home) === array(TRUE, '') && examineScanTarget($home.'/f1.txt') === array(TRUE, ''));
chdir($base);
check('a link is not followed, a FIFO is not read & a path that is not absolute is not looked up', is_dir('home') && examineScanTarget($base.'/home-link')[0] === FALSE && strpos(examineScanTarget($base.'/fifo')[1], 'neither a file nor a folder') !== FALSE && examineScanTarget('home')[0] === FALSE && examineScanTarget('')[0] === FALSE && examineScanTarget("/etc\0/x")[0] === FALSE);
check('a filesystem the kernel fills is refused', examineScanTarget('/proc/sys')[0] === FALSE && strpos(examineScanTarget('/proc/sys')[1], 'which the kernel fills') !== FALSE && strpos(examineScanTarget($base.'/gone')[1], 'does not exist') !== FALSE);
chdir($start);
list ($usable, $resolved, $notice) = resolveScanTarget($base.'/home-link');
check('a path that is typed is still resolved once, then examined', $usable && $resolved === $home && $notice === '');

// 3. A scan in the foreground writes down that it began, how far it is & that it ended.
$seen = array();
$ScannerHook = function ($path) use (&$seen) { list ($read, $state, $running) = readScanState(); $seen[] = array($read, $state['Phase'] ?? '', $running, $state['Pid'] ?? 0, $state['Id'] ?? ''); };
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
$ScannerHook = NULL;
list ($read, $state, $running) = readScanState();
check('a clean scan exits 0', $status === 0 && strpos($printed, 'Scanning '.$home.' with alpha.') !== FALSE, 'status '.$status);
check('while it runs it is read as running, by its own process', count($seen) >= 3 && $seen[0][0] === TRUE && $seen[0][1] === 'running' && $seen[0][2] === TRUE && $seen[0][3] === getmypid() && scanIdentifierIsValid($seen[0][4]), json_encode($seen[0] ?? NULL));
check('once it ends it is read as finished & not running', $read && $state['Phase'] === 'finished' && !$running && $state['ExitStatus'] === 0 && $state['Detached'] === FALSE && $state['Tally']['Read'] === 12 && $state['Id'] === $seen[0][4] && base64_decode($state['TargetEncoded']) === $home && $state['Scanners'] === array('alpha') && $state['StopReason'] === '');
check('its report is named for it & holds its name', $state['ReportPath'] === $ReportLoc.'/Scan-'.$state['Id'].'.json' && is_file($state['ReportPath']) && json_decode(file_get_contents($state['ReportPath']), TRUE)['Id'] === $state['Id'] && json_decode(file_get_contents($state['ReportPath']), TRUE)['Detached'] === FALSE);
check('the state is root\'s & 0600, & the scan folder holds nothing a scan staged', substr(sprintf('%o', fileperms($ScanStateFile)), -4) === '0600' && fileowner($ScanStateFile) === 0 && !file_exists($ScanWorkLoc.'/Stage') && !file_exists($ScanStopFile));
check('the log names the scan', logged('/A scan of .* began with alpha, as '.$state['Id'].'\./') === 1);

// 4. A scan that is asked to stop stops itself, says why, & calls nothing clean that no scanner judged.
$asked = FALSE;
$ScannerHook = function ($path) use (&$asked, $ScanStopFile) { if ($asked) return; $asked = TRUE; list ($read, $state, $running) = readScanState(); file_put_contents($ScanStopFile, $state['Id']."\n"); };
$ScannerRuns = 0;
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
$ScannerHook = NULL;
list ($read, $state, $running) = readScanState();
$report = json_decode(file_get_contents($state['ReportPath']), TRUE);
check('a stopped scan exits 3', $status === 3 && $state['ExitStatus'] === 3 && $state['Phase'] === 'finished' && !$running, 'status '.$status);
check('it says why, in what it prints, in its state & in its report', strpos($printed, 'The scan was stopped by an administrator.') !== FALSE && strpos($state['StopReason'], 'stopped by an administrator') !== FALSE && $report['StopReason'] === $state['StopReason']);
check('it read no file after it was asked', $report['Tally']['Read'] === 5 && $ScannerRuns === 1 && $report['Tally']['Clean'] === 5 && $report['Tally']['Incomplete'] === 0, json_encode($report['Tally']));
check('the request is removed & the stop is logged as a warning, once', !file_exists($ScanStopFile) && logged('/WARNING!!! The scan '.$state['Id'].' was stopped by an administrator/') === 1);
// A set one scanner judged & the next did not is not called clean, because the scan was asked to stop between the two.
$asked = FALSE; $ScannerRuns = 0;
$ScannerHook = function ($path) use (&$asked, $ScanStopFile) { if ($asked) return; $asked = TRUE; list ($read, $state, $running) = readScanState(); file_put_contents($ScanStopFile, $state['Id']."\n"); };
list ($status, $printed) = quiet('performScan', $home, array('alpha', 'second'), '');
$ScannerHook = NULL;
list ($read, $state, $running) = readScanState();
check('a scan asked to stop while one scanner runs does not run the next, & calls nothing clean on the word of one', $status === 3 && $ScannerRuns === 1 && $state['Tally']['Clean'] === 0 && $state['Tally']['Incomplete'] === 5 && $state['Tally']['Read'] === 5, json_encode($state['Tally']).' runs '.$ScannerRuns);
$ScannerRuns = 0;
// A request that names another scan is not this scan's to obey. One an earlier scan left is gone before this scan reads a file,
// & one that arrives while this scan runs stops nothing.
$ScanBatchFiles = 5; $ScannerRuns = 0; $leftAtFirstRun = NULL;
file_put_contents($ScanStopFile, "20200101-000000-aaaaaaaaaaaa\n");
$ScannerHook = function ($path) use (&$leftAtFirstRun, $ScanStopFile) { if ($leftAtFirstRun !== NULL) return; $leftAtFirstRun = file_exists($ScanStopFile); file_put_contents($ScanStopFile, "20200101-000000-bbbbbbbbbbbb\n"); };
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
$ScannerHook = NULL;
list ($read, $state, $running) = readScanState();
check('a request an earlier scan left is removed before the scan reads a file', $leftAtFirstRun === FALSE, json_encode($leftAtFirstRun));
check('a request that names another scan stops nothing, & is removed when the scan ends', $status === 0 && $ScannerRuns === 3 && $state['Tally']['Read'] === 12 && $state['Tally']['Clean'] === 12 && $state['StopReason'] === '' && !file_exists($ScanStopFile) && logged('/stopped by an administrator/') === 0, 'status '.$status.' runs '.$ScannerRuns.' '.json_encode($state['Tally']));
$ScannerRuns = 0;
// The request is written from outside, between two files, by a process that waits until the scan has read twenty files & judged none.
// Nothing is judged before the walk ends, because a batch holds more files than there are, so every file read by then is staged & unjudged.
$ScanBatchFiles = 100000;
for ($i = 13; $i <= 6000; $i++) file_put_contents($home.'/sub/g'.$i.'.txt', 'clean '.$i);
$watcher = proc_open(array(PHP_BINARY, '-r', '$stage = $argv[1]; $state = $argv[2]; $stop = $argv[3]; for ($i = 0; $i < 6000; $i++) { usleep(2000); $t = json_decode((string)@file_get_contents($state), TRUE); if (is_array($t) && $t["Phase"] === "running" && $t["Pid"] === (int)$argv[4] && is_dir($stage."/000000020")) { file_put_contents($stop, $t["Id"]."\n"); break; } }', $ScanWorkLoc.'/Stage', $ScanStateFile, $ScanStopFile, (string)getmypid()), array(0 => array('file', '/dev/null', 'r'), 1 => array('file', '/dev/null', 'w'), 2 => array('file', '/dev/null', 'w')), $pipes);
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
proc_close($watcher);
list ($read, $state, $running) = readScanState();
check('files staged when the request arrives are counted as not read in full', $status === 3 && $state['Tally']['Read'] >= 20 && $state['Tally']['Read'] < 6000 && $state['Tally']['Clean'] === 0 && $state['Tally']['Incomplete'] === $state['Tally']['Read'] && $ScannerRuns === 0, json_encode($state['Tally']).' runs '.$ScannerRuns.' status '.$status);
foreach ((array)glob($home.'/sub/g*.txt') as $spentFile) vanish($spentFile);
$ScanBatchFiles = 5;

// 4b. A scan that is sent a signal to end stops itself between two files, as it does when it is asked to.
foreach (array(SIGTERM => 'TERM', SIGINT => 'INT', SIGHUP => 'HUP') as $signalNumber => $signalName) {
  $sent = FALSE; $handlersAfterSignal = NULL; $watchedInScan = NULL; $ScannerRuns = 0;
  $ScannerHook = function ($path) use (&$sent, &$handlersAfterSignal, &$watchedInScan, $signalNumber) {
    global $ScanSignalsWatched;
    if ($sent) return; $sent = TRUE;
    $watchedInScan = $ScanSignalsWatched;
    posix_kill(getmypid(), $signalNumber); posix_kill(getmypid(), SIGTERM); posix_kill(getmypid(), SIGINT);
    $handlersAfterSignal = array(pcntl_signal_get_handler(SIGTERM), pcntl_signal_get_handler(SIGINT), pcntl_signal_get_handler(SIGHUP)); };
  list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
  $ScannerHook = NULL;
  list ($read, $state, $running) = readScanState();
  $report = json_decode((string)@file_get_contents($state['ReportPath']), TRUE);
  check('a scan sent '.$signalName.' stops between two files, with status 3', $status === 3 && $ScannerRuns === 1 && $state['Tally']['Read'] === 5 && $state['Tally']['Clean'] === 5 && $state['Phase'] === 'finished' && !$running, 'status '.$status.' runs '.$ScannerRuns.' '.json_encode($state['Tally']));
  check('it says which signal it was sent first, in its state, its report, its log & what it prints', $state['StopReason'] === 'The scan was sent the signal '.$signalName.' & stopped. What it had not read was not scanned.' && ($report['StopReason'] ?? '') === $state['StopReason'] && logged('/WARNING!!! The scan '.$state['Id'].' was sent the signal '.$signalName.' & stopped before it had read everything\./') === 1 && logged('/^WARNING!!! .*sent the signal/') === 1 && strpos($printed, 'The scan was sent the signal '.$signalName.' & stopped.') !== FALSE && !file_exists($ScanWorkLoc.'/Stage'));
  check('it watches for all three until it has ended, so a signal sent after '.$signalName.' does not end it where it stands', $watchedInScan === array(SIGTERM, SIGINT, SIGHUP) && $handlersAfterSignal === array('noteScanSignal', 'noteScanSignal', 'noteScanSignal') && $ScanSignalsWatched === array() && pcntl_signal_get_handler($signalNumber) === SIG_DFL, json_encode(array($watchedInScan, $handlersAfterSignal))); }
// At a terminal Ctrl+C reaches the scanner too, which may end with nothing to say. That is not a scanner that does not work.
$sent = FALSE; $ScannerRuns = 0; $ScannerSaysNothing = TRUE;
$ScannerHook = function ($path) use (&$sent) { if (!$sent) { $sent = TRUE; posix_kill(getmypid(), SIGINT); } };
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
$ScannerHook = NULL; $ScannerSaysNothing = FALSE;
list ($read, $state, $running) = readScanState();
check('a scanner that a signal ended with nothing to say stops the scan for the signal, & raises no error', $status === 3 && $ScannerRuns === 1 && $state['StopReason'] === 'The scan was sent the signal INT & stopped. What it had not read was not scanned.' && logged('/ERROR!!!/') === 0 && logged('/^WARNING!!! .*sent the signal INT/') === 1, 'status '.$status.' '.$state['StopReason'].' '.json_encode(preg_grep('/ERROR/', $GLOBALS['TestLog'])));
check('what it was handed is counted as not read in full, & never as clean', $state['Tally']['Read'] === 5 && $state['Tally']['Clean'] === 0 && $state['Tally']['Incomplete'] === 5, json_encode($state['Tally']));
// With no signal, a scanner that says nothing does not work, & that is error 50001 as it always was.
$ScannerSaysNothing = TRUE;
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
$ScannerSaysNothing = FALSE;
check('a scanner that says nothing when no signal was sent is still error 50001', $status === 3 && logged('/ERROR!!! 50001, The alpha scanner returned no verdict/') === 1 && strpos($printed, 'returned no verdict, so the scan stopped') !== FALSE);
// An administrator who asks a scan to stop did not end its scanner, so a scanner that says nothing then is still error 50001.
$asked = FALSE; $ScannerSaysNothing = TRUE;
$ScannerHook = function ($path) use (&$asked, $ScanStopFile) { if ($asked) return; $asked = TRUE; list ($read, $state, $running) = readScanState(); file_put_contents($ScanStopFile, $state['Id']."\n"); };
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
$ScannerHook = NULL; $ScannerSaysNothing = FALSE;
check('& so is one that says nothing while the scan is being asked to stop', $status === 3 && logged('/ERROR!!! 50001, The alpha scanner returned no verdict/') === 1 && logged('/stopped by an administrator/') === 0);
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
check('a scan that ends gives each signal back what it does by default, & the next scan is not stopped by a signal the last was sent', $status === 0 && $ScanSignalsWatched === array() && pcntl_signal_get_handler(SIGTERM) === SIG_DFL && pcntl_signal_get_handler(SIGINT) === SIG_DFL && pcntl_signal_get_handler(SIGHUP) === SIG_DFL && $ScanSignalReceived === 0);
// A signal this process ignores, as one started under nohup ignores HUP, is left ignored.
pcntl_signal(SIGHUP, SIG_IGN);
$watchedInScan = NULL;
$ScannerHook = function ($path) use (&$watchedInScan) { global $ScanSignalsWatched; if ($watchedInScan === NULL) { $watchedInScan = $ScanSignalsWatched; posix_kill(getmypid(), SIGHUP); } };
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
$ScannerHook = NULL;
check('a signal the process was started ignoring is left ignored, so a scan under nohup outlives its terminal', $status === 0 && $watchedInScan === array(SIGTERM, SIGINT) && strpos($printed, 'sent a signal') === FALSE && logged('/sent the signal/') === 0 && preg_match('/^SigIgn:\s*[0-9a-f]*[13579bdf]\s*$/mi', (string)file_get_contents('/proc/self/status')) === 1, json_encode($watchedInScan));
pcntl_signal(SIGHUP, SIG_DFL);
// Where PHP cannot handle a signal the scan still runs, & says in its log that a signal ends it where it stands.
$child = proc_open(array(PHP_BINARY, '-d', 'disable_functions=pcntl_signal', __FILE__, $tree, 'report-one-scan'), array(0 => array('file', '/dev/null', 'r'), 1 => array('pipe', 'w'), 2 => array('file', '/dev/null', 'w')), $pipes);
$childSaid = json_decode((string)stream_get_contents($pipes[1]), TRUE); fclose($pipes[1]); proc_close($child);
check('without pcntl a scan runs as it did, & warns that a signal ends it where it stands', is_array($childSaid) && $childSaid['HasSignalFunction'] === FALSE && $childSaid['Status'] === 0 && $childSaid['Watched'] === array() && count(preg_grep('/^WARNING!!! The scan [0-9a-f-]+ cannot answer a signal to end, because PHP cannot handle one here\. A signal ends it where it stands\.$/', (array)$childSaid['Log'])) === 1, json_encode($childSaid));
check('with pcntl it warns of no such thing', logged('/cannot answer a signal/') === 0 && logged('/began with alpha, as [0-9a-f-]+\.$/') === 1);

// 5. What a scan wrote down is checked before it is believed.
$good = json_decode(file_get_contents($ScanStateFile), TRUE);
function stateWith($changes) { global $good, $ScanStateFile; $state = array_merge($good, $changes); foreach ($changes as $key => $value) if ($value === '__unset__') unset($state[$key]); file_put_contents($ScanStateFile, json_encode($state)); return readScanState(); }
check('a state is read back as it was written', stateWith(array())[0] === TRUE);
foreach (array('Id' => '../x', 'Phase' => 'paused', 'Pid' => '12', 'ProcessStartTime' => NULL, 'BootId' => '__unset__', 'Tally' => 'none', 'Scanners' => 'alpha', 'TargetEncoded' => 5, 'Detached' => 'yes', 'ExitStatus' => '0', 'LogFile' => array(), 'ReportPath' => '__unset__', 'StopReason' => 7, 'StartedAt' => 1.5, 'UpdatedAt' => '__unset__') as $field => $bad) check('a state whose '.$field.' is wrong is not believed', stateWith(array($field => $bad)) === array(FALSE, array(), FALSE));
file_put_contents($ScanStateFile, 'not json'); check('a state that is not JSON is not believed', readScanState() === array(FALSE, array(), FALSE));
check('a scan is running when its process is the one that wrote the state', stateWith(array('Phase' => 'running', 'Pid' => getmypid(), 'ProcessStartTime' => readProcessStartTime(getmypid())))[2] === TRUE);
check('a finished scan is not running, whatever process it names', stateWith(array('Phase' => 'finished', 'Pid' => getmypid(), 'ProcessStartTime' => readProcessStartTime(getmypid())))[2] === FALSE);
check('a process number that is used again is not the scan', stateWith(array('Phase' => 'running', 'Pid' => getmypid(), 'ProcessStartTime' => readProcessStartTime(getmypid()) + 1))[2] === FALSE && stateWith(array('Phase' => 'running', 'Pid' => getmypid(), 'ProcessStartTime' => 0))[2] === FALSE);
check('the boot is the one the kernel names, & a state written on another boot names no scan that is running now', preg_match('/^[a-f0-9-]{36}$/', currentBootIdentifier()) === 1 && $good['BootId'] === currentBootIdentifier() && stateWith(array('Phase' => 'running', 'Pid' => getmypid(), 'ProcessStartTime' => readProcessStartTime(getmypid()), 'BootId' => '00000000-0000-0000-0000-000000000000'))[2] === FALSE && stateWith(array('Phase' => 'running', 'Pid' => getmypid(), 'ProcessStartTime' => readProcessStartTime(getmypid()), 'BootId' => ''))[2] === FALSE);
check('a process that is gone is not the scan', stateWith(array('Phase' => 'running', 'Pid' => 4194000, 'ProcessStartTime' => 5))[2] === FALSE && stateWith(array('Phase' => 'running', 'Pid' => 1, 'ProcessStartTime' => readProcessStartTime(1)))[2] === FALSE);

// 6. --app-scan-status says what the state says.
stateWith(array('Phase' => 'running', 'Pid' => getmypid(), 'ProcessStartTime' => readProcessStartTime(getmypid()), 'Detached' => TRUE, 'TargetEncoded' => base64_encode("/srv/a\nInfected  forged\x1b[2J")));
list ($status, $printed) = quiet('runScanStatusCommand');
check('a scan that is running is said to be, with its process', $status === 0 && strpos($printed, 'The scan '.$good['Id'].' is running, in the background.') !== FALSE && strpos($printed, 'Process                     '.getmypid()) !== FALSE && strpos($printed, 'Files read') !== FALSE);
check('what it scans is shown with no control character', strpos($printed, '/srv/a?Infected  forged?[2J') !== FALSE && preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $printed) === 0);
stateWith(array('Phase' => 'running', 'Pid' => 4194000, 'ProcessStartTime' => 5));
list ($status, $printed) = quiet('runScanStatusCommand');
check('a scan that died is said to have ended without finishing', $status === 0 && strpos($printed, 'ended without finishing & wrote no report') !== FALSE && strpos($printed, 'Process') === FALSE);
stateWith(array('Phase' => 'finished', 'ExitStatus' => 1, 'ReportPath' => $ReportLoc.'/Scan-x.json', 'StopReason' => 'It was stopped.'));
list ($status, $printed) = quiet('runScanStatusCommand');
check('a scan that ended is said to have, with its status, its report & why it stopped', $status === 0 && strpos($printed, 'No scan is running. The last one, '.$good['Id'].', ended with status 1.') !== FALSE && strpos($printed, 'Report                      '.$ReportLoc.'/Scan-x.json') !== FALSE && strpos($printed, 'It was stopped.') !== FALSE);
vanish($ScanStateFile);
list ($status, $printed) = quiet('runScanStatusCommand');
check('no state is no scan', $status === 0 && strpos($printed, 'No scan is running, & none has left a record here.') !== FALSE);
chmod($ScanWorkLoc, 0755);
file_put_contents($ScanStateFile, json_encode($good));
list ($status, $printed) = quiet('runScanStatusCommand');
check('a scan folder another account can open is not read', $status === 2 && strpos($printed, 'cannot be trusted') !== FALSE);
list ($status, $printed) = quiet('runScanStopCommand', '');
check('nor is anything in it asked to stop', $status === 2 && !file_exists($ScanStopFile));
file_put_contents($ScanWorkLoc.'/job-20261116-120000-0123456789ab.json', json_encode(array('Id' => '20261116-120000-0123456789ab', 'TargetEncoded' => base64_encode($home), 'Scanner' => 'alpha')));
list ($status, $printed) = quiet('runScanWorker', '20261116-120000-0123456789ab');
check('nor is a job in it believed, or even taken', $status === 2 && is_file($ScanWorkLoc.'/job-20261116-120000-0123456789ab.json'));
vanish($ScanWorkLoc.'/job-20261116-120000-0123456789ab.json');
chmod($ScanWorkLoc, 0700);

// 7. --app-scan-stop asks, & says what became of the scan.
stateWith(array('Phase' => 'finished'));
list ($status, $printed) = quiet('runScanStopCommand', '');
check('with no scan running nothing is asked', $status === 0 && strpos($printed, 'No scan is running.') !== FALSE && !file_exists($ScanStopFile) && logged('/asked to stop/') === 0);
$sleeper = proc_open(array('sleep', '2'), array(), $pipes); $sleeperPid = proc_get_status($sleeper)['pid'];
stateWith(array('Phase' => 'running', 'Pid' => $sleeperPid, 'ProcessStartTime' => readProcessStartTime($sleeperPid)));
list ($status, $printed) = quiet('runScanStopCommand', '20200101-000000-aaaaaaaaaaaa');
check('an identifier that names another scan stops nothing', $status === 2 && strpos($printed, 'The scan that is running is '.$good['Id'].', & not 20200101-000000-aaaaaaaaaaaa.') !== FALSE && !file_exists($ScanStopFile));
list ($status, $printed) = quiet('runScanStopCommand', $good['Id']);
check('the scan that is running is asked by its identifier, & the asking is logged', trim((string)@file_get_contents($ScanStopFile)) === $good['Id'] && substr(sprintf('%o', fileperms($ScanStopFile)), -4) === '0600' && strpos($printed, 'The scan '.$good['Id'].' was asked to stop.') !== FALSE && logged('/WARNING!!! The scan '.$good['Id'].' was asked to stop\./') === 1);
check('once its process is gone it is said to be no longer running', $status === 0 && strpos($printed, 'It is no longer running.') !== FALSE);
proc_close($sleeper); vanish($ScanStopFile);
$sleeper = proc_open(array('sleep', '3'), array(), $pipes); $sleeperPid = proc_get_status($sleeper)['pid'];
stateWith(array('Phase' => 'running', 'Pid' => $sleeperPid, 'ProcessStartTime' => readProcessStartTime($sleeperPid)));
$ScanStopWait = 1; $began = microtime(TRUE);
list ($status, $printed) = quiet('runScanStopCommand', '');
$waited = microtime(TRUE) - $began; $ScanStopWait = 4;
check('a scan that has not stopped when the wait ends is said to be running still, & the command exits 1', $status === 1 && strpos($printed, 'It is still running a scanner, & stops when that returns. Its process is '.$sleeperPid.'.') !== FALSE && trim((string)@file_get_contents($ScanStopFile)) === $good['Id'] && $waited >= 0.9 && $waited < 2.5, 'status '.$status.' after '.round($waited, 2).'s');
proc_terminate($sleeper); proc_close($sleeper); vanish($ScanStopFile);

// 8. A scan is started in the background by writing a job & starting a worker for it.
vanish($ScanStateFile);
list ($status, $printed) = quiet('startDetachedScan', $base.'/home-link', 'alpha');
$job = $WorkerCalls[0] ?? array('', '', '');
list ($read, $state, $running) = readScanState();
check('the worker is started for a job only root can read, & is handed nothing but its name', $status === 0 && count($WorkerCalls) === 1 && $job[0] === '--app-scan-worker' && scanIdentifierIsValid($job[1]) && $job[2] === '0600', json_encode($WorkerCalls));
check('the worker scans what the job names, under the name of the job', $WorkerStatus === 0 && $read && $state['Id'] === $job[1] && $state['Detached'] === TRUE && base64_decode($state['TargetEncoded']) === $home && $state['Tally']['Read'] === 12 && $state['ReportPath'] === $ReportLoc.'/Scan-'.$job[1].'.json');
check('the operator is told its name & where its log is', strpos($printed, 'The scan '.$job[1].' of '.$home.' was started in the background.') !== FALSE && strpos($printed, 'It has already ended, with status 0.') !== FALSE && strpos($printed, 'Its log is /nowhere/test.log') !== FALSE);
check('the job is gone once it has been run', count(glob($ScanWorkLoc.'/job-*.json')) === 0);
list ($status, $printed) = quiet('runScanWorker', $job[1]);
check('a second worker for the same job finds nothing & scans nothing', $status === 2 && logged('/WARNING!!! A worker was started for a scan & found no job to take/') === 1 && strpos($printed, 'There is no such job.') !== FALSE);
foreach (array('', '../../etc/passwd', "20261116-120000-0123456789ab\n", '20261116-120000-0123456789zz') as $notAJob) { list ($status, $printed) = quiet('runScanWorker', $notAJob); check('a worker handed '.json_encode($notAJob).' scans nothing', $status === 2); }
$WorkerCalls = array(); $WorkerMode = 'refuse';
list ($status, $printed) = quiet('startDetachedScan', $home, 'alpha');
check('a worker that cannot be started is an error, & its job is removed', $status === 2 && count($WorkerCalls) === 1 && logged('/ERROR!!! 50004, A scan could not be started in the background! setsid could not be found\./') === 1 && count(glob($ScanWorkLoc.'/job-*.json')) === 0 && strpos($printed, 'could not be started in the background') !== FALSE);
// A worker that was started & never takes its job has its job withdrawn, so nothing is scanned late.
$WorkerCalls = array(); $WorkerMode = 'ignore'; vanish($ScanStateFile); $began = microtime(TRUE);
list ($status, $printed) = quiet('startDetachedScan', $home, 'alpha');
$waited = microtime(TRUE) - $began; $job = $WorkerCalls[0] ?? array('', '', '');
check('a scan whose worker never takes its job is not reported as started', $status === 2 && $waited >= 0.9 && $waited < 3 && strpos($printed, 'was started in the background') === FALSE && strpos($printed, 'The worker did not take its job within 1 seconds.') !== FALSE && strpos($printed, 'nothing will be scanned') !== FALSE, 'status '.$status.' after '.round($waited, 2).'s '.trim($printed));
check('its job is withdrawn, & that is an error', count(glob($ScanWorkLoc.'/job-*.json')) === 0 && logged('/ERROR!!! 50004, A scan could not be started in the background! The worker did not take its job within 1 seconds, so the job was withdrawn & nothing will be scanned\./') === 1 && logged('/was started in the background/') === 0);
list ($status, $printed) = quiet('runScanWorker', $job[1]);
check('a worker that wakes after its job was withdrawn scans nothing', $status === 2 && !file_exists($ScanStateFile) && logged('/found no job to take/') === 1);
// A worker that took its job & did not begin the scan is not reported as started either, & its own log is where the reason is.
$WorkerCalls = array(); $WorkerMode = 'take';
list ($status, $printed) = quiet('startDetachedScan', $home, 'alpha');
$job = $WorkerCalls[0] ?? array('', '', '');
check('a scan whose worker took its job & did not begin is not reported as started', $status === 2 && strpos($printed, 'was started in the background') === FALSE && strpos($printed, 'The scan was not begun. The worker took its job & did not begin the scan within 1 seconds.') !== FALSE && strpos($printed, 'It is named Worker-'.$job[1].', in /nowhere') !== FALSE && strpos($printed, 'is running, & one scan runs at a time') === FALSE, trim($printed));
check('that is a warning which names the worker, & no error, because the worker logs its own', logged('/WARNING!!! A scan of .* was handed to a worker as '.$job[1].', & the worker did not begin it\. The log of the worker says why\./') === 1 && logged('/ERROR!!!/') === 0 && logged('/was started in the background/') === 0);
$WorkerCalls = array(); $WorkerMode = 'take while another runs';
list ($status, $printed) = quiet('startDetachedScan', $home, 'alpha');
check('where another scan began first, the operator is told which', $status === 2 && strpos($printed, 'The scan was not begun.') !== FALSE && strpos($printed, 'The scan '.$good['Id'].' is running, & one scan runs at a time.') !== FALSE && strpos($printed, 'was started in the background') === FALSE, trim($printed));
vanish($ScanStateFile);
// A job is taken by removing it. Where it cannot be removed it was not taken, & is not run. A filesystem mounted read only stands in for a removal that fails.
$readOnlyScans = $other.'/detach-read-only'; fresh($readOnlyScans, 0700);
$keptScanWorkLoc = $ScanWorkLoc; $ScanWorkLoc = $readOnlyScans;
file_put_contents($readOnlyScans.'/job-20261116-120000-0123456789ab.json', json_encode(array('Id' => '20261116-120000-0123456789ab', 'TargetEncoded' => base64_encode($home), 'Scanner' => 'alpha'))); chmod($readOnlyScans.'/job-20261116-120000-0123456789ab.json', 0600);
// The other scratch folder is a filesystem of its own, mounted for this run & gone with it. It is made read only for one check & writable again.
register_shutdown_function(function () use ($TestOther) { runCommand(array('mount', '-o', 'remount,rw', $TestOther)); });
list ($mountStatus, $mountSaid) = runCommand(array('mount', '-o', 'remount,ro', $TestOther));
$isReadOnly = (@file_put_contents($readOnlyScans.'/probe', 'x') === FALSE);
list ($status, $printed) = quiet('runScanWorker', '20261116-120000-0123456789ab');
$loggedNoJob = logged('/WARNING!!! A worker was started for a scan & found no job to take/'); $loggedErrors = logged('/ERROR!!!/');
list ($remountStatus, $remountSaid) = runCommand(array('mount', '-o', 'remount,rw', $TestOther));
check('the other scratch folder could be made writable again', $remountStatus === 0 && @file_put_contents($readOnlyScans.'/probe', 'x') === 1, $remountSaid);
check('a job that could be read & could not be removed was not taken, & is not run', $mountStatus === 0 && $isReadOnly && $status === 2 && $loggedNoJob === 1 && $loggedErrors === 0 && is_file($readOnlyScans.'/job-20261116-120000-0123456789ab.json') && !file_exists($readOnlyScans.'/scan.lock'), 'mount '.$mountStatus.' read only '.json_encode($isReadOnly).' status '.$status.' warnings '.$loggedNoJob.' errors '.$loggedErrors);
$ScanWorkLoc = $keptScanWorkLoc;
$WorkerCalls = array(); $WorkerMode = 'run';
foreach (array(array($base.'/gone', 'alpha', 'does not exist'), array("$home\n", 'alpha', 'was refused'), array($home, 'nosuch', 'no scanner called'), array('', 'alpha', 'Name the file or the folder to scan')) as $refusal) {
  list ($status, $printed) = quiet('startDetachedScan', $refusal[0], $refusal[1]);
  check('what a scan in the foreground refuses is refused before anything is started: '.$refusal[2], $status === 2 && count($WorkerCalls) === 0 && count(glob($ScanWorkLoc.'/job-*.json')) === 0 && strpos($printed, $refusal[2]) !== FALSE, trim($printed)); }
stateWith(array('Phase' => 'running', 'Pid' => getmypid(), 'ProcessStartTime' => readProcessStartTime(getmypid())));
list ($status, $printed) = quiet('startDetachedScan', $home, 'alpha');
check('no scan is started while one is running', $status === 2 && count($WorkerCalls) === 0 && count(glob($ScanWorkLoc.'/job-*.json')) === 0 && strpos($printed, 'Another scan is running') !== FALSE && logged('/WARNING!!! A scan of .* was refused, because another scan is running\./') === 1);
// A job whose target has gone by the time the worker runs is an error, & nothing is scanned.
vanish($ScanStateFile);
file_put_contents($ScanWorkLoc.'/job-20261116-120000-0123456789ab.json', json_encode(array('Id' => '20261116-120000-0123456789ab', 'TargetEncoded' => base64_encode($base.'/gone'), 'Scanner' => 'alpha'))); chmod($ScanWorkLoc.'/job-20261116-120000-0123456789ab.json', 0600);
list ($status, $printed) = quiet('runScanWorker', '20261116-120000-0123456789ab');
check('a job that names what is no longer there is an error', $status === 2 && logged('/ERROR!!! 50000, A scan could not start! .*does not exist/') === 1 && !file_exists($ScanStateFile));
file_put_contents($ScanWorkLoc.'/job-20261116-120000-0123456789ab.json', json_encode(array('Id' => '20261116-120000-ffffffffffff', 'TargetEncoded' => base64_encode($home), 'Scanner' => 'alpha'))); chmod($ScanWorkLoc.'/job-20261116-120000-0123456789ab.json', 0600);
list ($status, $printed) = quiet('runScanWorker', '20261116-120000-0123456789ab');
check('a job that names another job is not run', $status === 2 && !file_exists($ScanStateFile));
// A job & a request to stop that an earlier scan left are removed when the next scan takes the lock.
// A job is taken within the wait or withdrawn, so one twice as old as the wait was left by a command that was killed. A newer one is its own worker's to take.
file_put_contents($ScanWorkLoc.'/job-20200101-000000-aaaaaaaaaaaa.json', '{}'); touch($ScanWorkLoc.'/job-20200101-000000-aaaaaaaaaaaa.json', time() - 3);
file_put_contents($ScanWorkLoc.'/job-20200101-000000-bbbbbbbbbbbb.json', '{}'); touch($ScanWorkLoc.'/job-20200101-000000-bbbbbbbbbbbb.json', time() - 1);
file_put_contents($ScanStopFile, "20200101-000000-aaaaaaaaaaaa\n");
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
check('a job nobody can still take is removed by the next scan, with a request to stop that nothing obeyed', $status === 0 && !file_exists($ScanWorkLoc.'/job-20200101-000000-aaaaaaaaaaaa.json') && !file_exists($ScanStopFile));
check('a job its worker may still take is left for that worker', is_file($ScanWorkLoc.'/job-20200101-000000-bbbbbbbbbbbb.json'));
vanish($ScanWorkLoc.'/job-20200101-000000-bbbbbbbbbbbb.json');

// 9. A scan that cannot write down what it is doing.
// A folder where the state goes cannot be written over, which stands in for a disk that is full.
vanish($ScanStateFile); mkdir($ScanStateFile);
$ScannerRuns = 0;
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
check('a scan that cannot write down that it began does not begin', $status === 2 && $ScannerRuns === 0 && strpos($printed, 'The scan could not start. What a scan writes down about itself could not be written.') !== FALSE && logged('/ERROR!!! 50000, A scan could not start! What a scan writes down about itself could not be written\./') === 1 && logged('/began with/') === 0);
check('it leaves nothing staged, no report, & the lock free', !file_exists($ScanWorkLoc.'/Stage') && !file_exists($ScanWorkLoc.'/Scratch') && flock($probe = fopen($ScanWorkLoc.'/scan.lock', 'c'), LOCK_EX | LOCK_NB) && fclose($probe));
vanish($ScanStateFile);
// A scan writes down how far it is as it goes, when five seconds have passed. The scanner sets the clock back here, & reads what was written at its next run.
$seen = array(); $ScannerRuns = 0;
$ScannerHook = function ($path) use (&$seen) { global $ScanStateSavedAt; list ($read, $state, $running) = readScanState(); $seen[] = $state['Tally'] ?? array(); $ScanStateSavedAt = time() - 10; };
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
$ScannerHook = NULL;
check('a scan writes down how far it is as it goes', $status === 0 && count($seen) === 3 && $seen[0]['Read'] === 0 && $seen[1]['Read'] === 5 && $seen[1]['Clean'] === 5 && $seen[2]['Read'] === 10 && $seen[2]['Clean'] === 10, json_encode(array_map(function ($tally) { return array($tally['Read'] ?? NULL, $tally['Clean'] ?? NULL); }, $seen)));
// It is not written again for every file. Nothing sets the clock back here, so nothing is written between the beginning & the end.
$seen = array();
$ScannerHook = function ($path) use (&$seen) { list ($read, $state, $running) = readScanState(); $seen[] = $state['Tally']['Read'] ?? NULL; };
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
$ScannerHook = NULL;
check('& does not write it down again for every file', $status === 0 && $seen === array(0, 0, 0), json_encode($seen));
// A scanner may run for a long time, so the same is asked between two runs of a scanner. The second scanner reads what was written after the first ran.
$seen = array();
$ScannerHook = function ($path) use (&$seen) { global $ScanStateSavedAt; list ($read, $state, $running) = readScanState(); $seen[] = array($state['Tally']['Read'] ?? NULL, $state['Tally']['ScannerRuns'] ?? NULL); $ScanStateSavedAt = time() - 10; };
list ($status, $printed) = quiet('performScan', $home.'/sub', array('alpha', 'second'), '');
$ScannerHook = NULL;
check('it writes down how far it is between two runs of a scanner as well', $status === 0 && $seen === array(array(0, 0), array(4, 1)), json_encode($seen));
// A scan that can no longer write goes on, says so once, & says at its end what an administrator will be shown.
$broken = FALSE; $ScannerRuns = 0;
$ScannerHook = function ($path) use (&$broken) { global $ScanStateSavedAt, $ScanStateFile; if (!$broken) { $broken = TRUE; vanish($ScanStateFile); mkdir($ScanStateFile); } $ScanStateSavedAt = time() - 10; };
list ($status, $printed) = quiet('performScan', $home, array('alpha'), '');
$ScannerHook = NULL;
check('a scan that can no longer write down how far it is goes on to its end', $status === 0 && $ScannerRuns === 3 && logged('/A scan of .* ended with status 0\\. It read 12 file\\(s\\)/') === 1, 'status '.$status.' runs '.$ScannerRuns);
check('it says so once, however often it fails, & does not try again for every file', logged('/WARNING!!! The scan [0-9a-f-]+ could not write down how far it is, so --app-scan-status may show less than it has done\./') === 1 && time() - (int)$GLOBALS['ScanStateSavedAt'] <= 2, 'last tried '.(time() - (int)$GLOBALS['ScanStateSavedAt']).'s ago');
check('& says at its end that it will be read as a scan that did not finish', logged('/WARNING!!! The scan [0-9a-f-]+ ended with status 0 & could not write that down, so --app-scan-status will say it ended without finishing\./') === 1);
vanish($ScanStateFile);
// 10. A scan that sets a scanner aside says so wherever a scan says how it went. Every check in this section was added for v0.0.4.
// dead is a scanner that leaves everything unfinished, the file of this application's own included.
$aside = $base.'/aside'; fresh($aside);
for ($i = 1; $i <= 12; $i++) file_put_contents($aside.'/f'.sprintf('%02d', $i).'.txt', 'clean '.$i);
$asideReason = 'It left 3 file(s) in a row unfinished, & then could not judge a file of this application\'s own.';
$fewerRow = '  '.str_pad('Judged by fewer scanners', 28);
$ScanBatchFiles = 5; $WriteScanReports = TRUE; $ScannerHook = NULL; $ScannerSaysNothing = FALSE; $ScannerRuns = 0;
list ($status, $printed) = quiet('performScan', $aside, array('alpha', 'dead'), '');
list ($read, $state, $running) = readScanState();
$report = $read ? json_decode((string)file_get_contents($state['ReportPath']), TRUE) : array();
check('a scan that set a scanner aside & found nothing exits 3 & not 0, & ran no scanner more than it had to', $status === 3 && $ScannerRuns === 10, 'status '.$status.' runs '.$ScannerRuns);
check('what it wrote down says the same', $read && !$running && $state['Phase'] === 'finished' && $state['ExitStatus'] === 3 && $state['Tally']['Read'] === 12 && $state['Tally']['Partial'] === 10 && $state['Tally']['Clean'] === 0 && $state['Tally']['Incomplete'] === 2 && $state['StopReason'] === '', json_encode($state['Tally'] ?? NULL));
check('its report names the scanner it set aside & why, & counts what was judged without it', field($report, 'SetAside') === array('dead' => $asideReason) && field($report, 'Scanners') === array('alpha', 'dead') && field($report, 'ExitStatus') === 3 && field(field($report, 'Tally'), 'Partial') === 10 && field(field($report, 'Tally'), 'Clean') === 0 && field(field($report, 'Tally'), 'ScannerRuns') === 10 && field($report, 'Notes') === array('The dead scanner was set aside. '.$asideReason) && count((array)field($report, 'Findings')) === 2, json_encode(array(field($report, 'SetAside'), field($report, 'Tally'), field($report, 'Notes'))));
check('the summary counts them on a line of their own, & says which scanner was set aside', strpos($printed, $fewerRow.'10'.$Lol) !== FALSE && strpos($printed, '  '.str_pad('Clean', 28).'0'.$Lol) !== FALSE && strpos($printed, '  '.str_pad('Not read in full', 28).'2'.$Lol) !== FALSE && strpos($printed, '  The dead scanner was set aside. '.$asideReason.$Lol) !== FALSE, $printed);
check('the log is told as it happens, by the name of the scan, & again where the scan ends', logged('/^WARNING!!! The dead scanner is not working & was set aside by the scan '.$state['Id'].', which goes on without it\\. /') === 1 && logged('/^Op-Act: A scan of .* ended with status 3\\. It read 12 file\\(s\\) & found 0 infected, 0 suspicious & 2 it could not read in full\\. Fewer scanners than were asked for judged 10 of them\\.$/') === 1 && logged('/ERROR!!!/') === 0, json_encode($TestLog));
check('nothing it staged is left, the file of this application\'s own included', !file_exists($ScanWorkLoc.'/Stage') or scandir($ScanWorkLoc.'/Stage') === array('.', '..'));
list ($statusOfStatus, $printedStatus) = quiet('runScanStatusCommand');
check('--app-scan-status says how many were judged by fewer scanners, beside the status that explains', $statusOfStatus === 0 && strpos($printedStatus, 'ended with status 3.') !== FALSE && strpos($printedStatus, $fewerRow.'10'.$Lol) !== FALSE && strpos($printedStatus, '  '.str_pad('Not read in full', 28).'2'.$Lol) !== FALSE, $printedStatus);

$ScannerRuns = 0;
$stopReason = 'The dead scanner is not working & no other was running, so the scan stopped. Nothing it had not judged was called clean.';
list ($status, $printed) = quiet('performScan', $aside, array('dead'), '');
list ($read, $state, $running) = readScanState();
$report = $read ? json_decode((string)file_get_contents($state['ReportPath']), TRUE) : array();
check('a scan whose only scanner is not working stops with error 50006, once, & exits 3', $status === 3 && $ScannerRuns === 7 && logged('/^ERROR!!! 50006, The dead scanner is not working & no other was running, so the scan '.$state['Id'].' was stopped! /') === 1 && logged('/ERROR!!!/') === 1 && logged('/WARNING!!! The dead scanner/') === 0, 'status '.$status.' runs '.$ScannerRuns.' '.json_encode($TestLog));
check('it says why wherever it says how it went, & calls nothing clean', $state['StopReason'] === $stopReason && $state['ExitStatus'] === 3 && field($report, 'StopReason') === $stopReason && field($report, 'SetAside') === array('dead' => $asideReason) && field(field($report, 'Tally'), 'Clean') === 0 && field(field($report, 'Tally'), 'Partial') === 0 && field(field($report, 'Tally'), 'Read') === 5 && field(field($report, 'Tally'), 'Incomplete') === 5 && strpos($printed, $Lol.$stopReason.$Lol) !== FALSE && logged('/^Op-Act: A scan of .* ended with status 3\\. It read 5 file\\(s\\) & found 0 infected, 0 suspicious & 5 it could not read in full\\. The dead scanner is not working & no other was running, so the scan stopped\\./') === 1, json_encode(field($report, 'Tally')));

$ScannerRuns = 0;
list ($status, $printed) = quiet('performScan', $aside, array('alpha'), '');
list ($read, $state, $running) = readScanState();
$reportText = $read ? (string)file_get_contents($state['ReportPath']) : '';
$report = json_decode($reportText, TRUE);
check('a scan that set no scanner aside says so as an empty object in its report, counts none, & exits 0', $status === 0 && $ScannerRuns === 3 && preg_match('/"SetAside": \\{\\},/', $reportText) === 1 && field($report, 'SetAside') === array() && field(field($report, 'Tally'), 'Partial') === 0 && field(field($report, 'Tally'), 'Clean') === 12 && strpos($printed, $fewerRow.'0'.$Lol) !== FALSE && logged('/[Ff]ewer scanners/') === 0 && logged('/^Op-Act: A scan of .* ended with status 0\\. It read 12 file\\(s\\) & found 0 infected, 0 suspicious & 0 it could not read in full\\.$/') === 1, $reportText);
list ($statusOfStatus, $printedStatus) = quiet('runScanStatusCommand');
check('& --app-scan-status counts none', $statusOfStatus === 0 && strpos($printedStatus, 'ended with status 0.') !== FALSE && strpos($printedStatus, $fewerRow.'0'.$Lol) !== FALSE, $printedStatus);

file_put_contents($aside.'/f12.txt', 'EVIL, & read last');
$ScannerRuns = 0;
list ($status, $printed) = quiet('performScan', $aside, array('alpha', 'dead'), '');
list ($read, $state, $running) = readScanState();
check('a scan that set a scanner aside & found something exits 1, because a threat outranks a file that was not judged by every scanner', $status === 1 && $ScannerRuns === 12 && $state['ExitStatus'] === 1 && $state['Tally']['Infected'] === 1 && $state['Tally']['Partial'] === 9 && $state['Tally']['Incomplete'] === 2 && $state['Tally']['Clean'] === 0 && logged('/ended with status 1\\. It read 12 file\\(s\\) & found 1 infected, 0 suspicious & 2 it could not read in full\\. Fewer scanners than were asked for judged 9 of them\\.$/') === 1, 'status '.$status.' runs '.$ScannerRuns.' '.json_encode($state['Tally'] ?? NULL));
stateWith(array('Phase' => 'finished', 'ExitStatus' => 0, 'Tally' => array('Read' => 5, 'Infected' => 0, 'Suspicious' => 0, 'Quarantined' => 0, 'Incomplete' => 0)));
list ($statusOfStatus, $printedStatus) = quiet('runScanStatusCommand');
check('what a scan of an earlier version wrote down holds no such count, & is read as none', $statusOfStatus === 0 && strpos($printedStatus, 'ended with status 0.') !== FALSE && strpos($printedStatus, $fewerRow.'0'.$Lol) !== FALSE && strpos($printedStatus, '  '.str_pad('Files read', 28).'5'.$Lol) !== FALSE, $printedStatus);
vanish($ScanStateFile);

// 11. Which parts are watching, with the real lock, the real scan folder & a scanner that is a stub. Every check in this section was added for v0.0.5.
// Documentation/Build/Tests/test_hrprotect_coverage-cli.php has every case of each function. What is here is what only the real lock, the real folders & a real scan can show.
// The contract accepts one pipeline here, Alpha, which the Engine kept & which is the default scanner, & the event record is switched off.
$ScanBatchFiles = 5; $WriteScanReports = TRUE; $ScannerHook = NULL; $ScannerSaysNothing = FALSE; $ScannerRuns = 0;
$AcceptedPipelines = array('Alpha' => 'v1.0');
$cover = $base.'/cover'; fresh($cover);
for ($i = 1; $i <= 12; $i++) file_put_contents($cover.'/f'.sprintf('%02d', $i).'.txt', 'clean '.$i);
list ($standingState, $standingVersion, $standingNotice) = eventCoreStanding();
$alphaRow = array('Part' => 'Alpha', 'Kind' => 'scanner', 'Category' => 0, 'State' => 'ready', 'Version' => '', 'Note' => 'It is the default scanner.');
$coreRow = array('Part' => 'Event Core', 'Kind' => 'core', 'Category' => 0, 'State' => 'off', 'Version' => $standingVersion, 'Note' => '--Record Events-- is FALSE in config.php.');
// From v0.0.7 the scan on a schedule has a row as well, which comes last. No path is set here until section 13, so it is off.
$scheduleOff = array('Part' => 'Scheduled scan', 'Kind' => 'timer', 'Category' => 0, 'State' => 'off', 'Version' => '', 'Note' => 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled.');
// From v0.0.8 the check on a schedule has a row as well, which comes after it. systemd is not running here until section 13, so it is off & says so.
$checkOff = array('Part' => 'Scheduled check', 'Kind' => 'timer', 'Category' => 0, 'State' => 'off', 'Version' => '', 'Note' => 'systemd is not running on this server, so nothing HRProtect writes looks at these parts on a schedule.  sudo php protectCore.php --app-coverage-scheduled  looks once.');
$judged = ' It judged a file of this application\'s own.';
$lockNotice = 'Another scan is running, or  --app-coverage --probe  is, & one of them runs at a time.';
$noScannerReady = 'No scanner is ready for a scan that names none. --Default Virus Scanner-- in config.php is alpha.';
function scanFolderHolds() { global $ScanWorkLoc; clearstatcache(TRUE); $names = array_values(array_diff(scandir($ScanWorkLoc), array('.', '..'))); sort($names); return $names; }
function lockIsFree() { global $ScanWorkLoc; $probe = fopen($ScanWorkLoc.'/scan.lock', 'c'); $free = flock($probe, LOCK_EX | LOCK_NB); if ($free) flock($probe, LOCK_UN); fclose($probe); return $free; }

// 11a. Looking.
$heldBefore = scanFolderHolds();
list ($result, $printed) = quiet('gatherCoverage', FALSE);
check('the Event Core of the tree is the version it reports, with the mark the Engine\'s copy carries, & is off here', $standingState === 'off' && preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+(?:ur|r)$/', (string)$standingVersion) === 1, json_encode(array($standingState, $standingVersion)));
check('looking at the parts runs no scanner, & leaves the scan folder as it was', $result === array(TRUE, TRUE, array($alphaRow, $coreRow, $scheduleOff, $checkOff), array(), FALSE) && $ScannerRuns === 0 && scanFolderHolds() === $heldBefore && lockIsFree() && $TestLog === array() && $printed === '', json_encode($result));

// 11b. Trying.
$seen = array();
$ScannerHook = function ($path) use (&$seen) { global $ScanWorkLoc; clearstatcache(TRUE); $seen[] = array(basename($path), substr(sprintf('%o', fileperms($path)), -4), substr(sprintf('%o', fileperms(dirname($path))), -4), strpos($path, $ScanWorkLoc.'/Stage/probe-') === 0, is_dir($ScanWorkLoc.'/Scratch'), lockIsFree(), (string)file_get_contents($path)); };
$stateExisted = file_exists($ScanStateFile);
list ($result, $printed) = quiet('gatherCoverage', TRUE);
$ScannerHook = NULL;
check('with each part tried the scanner is handed one file, & its row says it judged it', $result === array(TRUE, TRUE, array(array_merge($alphaRow, array('Note' => $alphaRow['Note'].$judged)), $coreRow, $scheduleOff, $checkOff), array(), TRUE) && $ScannerRuns === 1 && $printed === '', json_encode($result));
check('the file is this application\'s own, 0600 in a folder that is 0700 in the scan folder, & the lock of a scan is held while the scanner has it', $seen === array(array('hrprotect-scanner-check.txt', '0600', '0700', TRUE, TRUE, FALSE, 'This file was made by HRProtect to learn whether a scanner is working. It holds nothing else.'.PHP_EOL)), json_encode($seen));
check('nothing it made is left, the lock is free again & nothing is written down as a scan would write it', !file_exists($ScanWorkLoc.'/Stage') && !file_exists($ScanWorkLoc.'/Scratch') && lockIsFree() && file_exists($ScanStateFile) === $stateExisted && $TestLog === array(), json_encode(scanFolderHolds()));
$ScannerRuns = 0; $ScannerSaysNothing = TRUE;
list ($result, $printed) = quiet('gatherCoverage', TRUE);
$ScannerSaysNothing = FALSE;
check('a scanner that says nothing of the file is unable, & with it no scanner is ready', $result === array(TRUE, FALSE, array(array_merge($alphaRow, array('State' => 'unable', 'Note' => 'It could not judge a file of this application\'s own, & said nothing of it.')), $coreRow, $scheduleOff, $checkOff), array($noScannerReady), TRUE) && $ScannerRuns === 1, json_encode($result));
check('it too leaves nothing behind & the lock free', !file_exists($ScanWorkLoc.'/Stage') && !file_exists($ScanWorkLoc.'/Scratch') && lockIsFree());

// 11c. While the lock is held. A scan that is running holds it & has files staged, so --probe must ask no scanner & must leave what is staged alone.
$held = fopen($ScanWorkLoc.'/scan.lock', 'c'); flock($held, LOCK_EX);
fresh($ScanWorkLoc.'/Stage', 0700); file_put_contents($ScanWorkLoc.'/Stage/held.txt', 'what a running scan staged');
$ScannerRuns = 0;
list ($result, $printed) = quiet('gatherCoverage', TRUE);
check('while the lock is held no scanner is asked, coverage is whole by what was looked at, & no scanner is said to have been asked', $result === array(TRUE, TRUE, array($alphaRow, $coreRow, $scheduleOff, $checkOff), array('No scanner was handed a file to judge. '.$lockNotice), FALSE) && $ScannerRuns === 0 && $TestLog === array(), json_encode($result));
check('what the running scan staged is exactly as it was', (string)@file_get_contents($ScanWorkLoc.'/Stage/held.txt') === 'what a running scan staged' && !file_exists($ScanWorkLoc.'/Scratch') && !lockIsFree());
list ($status, $printed) = quiet('performScan', $cover, array('alpha'), '');
check('a scan asked for while the lock is held is refused, & is told what may hold it', $status === 2 && $ScannerRuns === 0 && strpos($printed, 'The scan could not start. '.$lockNotice) !== FALSE && strpos($printed, '-fp') === FALSE && logged('/^WARNING!!! A scan of .* was refused, because another scan is running, or  --app-coverage --probe  is\\.$/') === 1 && logged('/ERROR!!!/') === 0 && (string)@file_get_contents($ScanWorkLoc.'/Stage/held.txt') === 'what a running scan staged', 'status '.$status.' '.json_encode($TestLog));
flock($held, LOCK_UN); fclose($held);
vanish($ScanWorkLoc.'/Stage');

// 11d. Where the scan folder cannot be made ready. A scan could not start either, so coverage is not whole.
makeFolder($ReportLoc, 0755);
list ($result, $printed) = quiet('gatherCoverage', TRUE);
makeFolder($ReportLoc, 0700);
check('a folder of a scan that another account can open stops every scanner being asked, & the note says which folder', $result === array(TRUE, FALSE, array($alphaRow, $coreRow, $scheduleOff, $checkOff), array('No scanner was handed a file to judge. '.$ReportLoc.' can be opened by an account other than root. Run -fp as root.'), FALSE) && $ScannerRuns === 0 && !file_exists($ScanWorkLoc.'/Stage') && lockIsFree(), json_encode($result));

// 11e. What a scan keeps. It asks as it begins, runs no scanner to learn it, & its report holds the answer.
$ScannerRuns = 0;
list ($status, $printed) = quiet('performScan', $cover, array('alpha'), '');
list ($read, $state, $running) = readScanState();
$reportText = $read ? (string)file_get_contents($state['ReportPath']) : '';
$report = json_decode($reportText, TRUE);
check('a scan after all that starts as it always did, & runs no scanner for coverage', $status === 0 && $ScannerRuns === 3 && logged('/WARNING!!!/') === 0 && logged('/ERROR!!!/') === 0, 'status '.$status.' runs '.$ScannerRuns.' '.json_encode($TestLog));
check('its report holds every part as it began, & that coverage was whole', field($report, 'Coverage') === array('Whole' => TRUE, 'Parts' => array($alphaRow, $coreRow, $scheduleOff, $checkOff), 'Notes' => array()) && field($report, 'Notes') === array() && preg_match('/"Coverage": \\{\\s+"Whole": true,/', $reportText) === 1, json_encode(field($report, 'Coverage')));
check('& the summary says nothing of coverage', strpos($printed, 'Not every part') === FALSE);
// A pipeline the contract accepts & nothing has. The tree holds no pipeline called Ghost, so it is detached.
$AcceptedPipelines = array('Alpha' => 'v1.0', 'Ghost' => 'v1.0');
$ghostRow = array('Part' => 'Ghost', 'Kind' => 'pipeline', 'Category' => 0, 'State' => 'detached', 'Version' => '', 'Note' => 'Resources/Pipelines/Ghost/pipelineConfig.php is not installed.');
$ghostNote = 'Not every part of HRProtect was watching as this scan began. Ghost is detached. Run  --app-coverage  to see each part.';
$ScannerRuns = 0;
list ($status, $printed) = quiet('performScan', $cover, array('alpha'), '');
list ($read, $state, $running) = readScanState();
$report = $read ? json_decode((string)file_get_contents($state['ReportPath']), TRUE) : array();
check('a scan that began with a part detached exits as it would have, & runs what it was asked to', $status === 0 && $ScannerRuns === 3 && $state['ExitStatus'] === 0 && $state['Tally']['Clean'] === 12, 'status '.$status.' runs '.$ScannerRuns);
check('its report says coverage was not whole, holds the part with its reason, & holds the note', field($report, 'Coverage') === array('Whole' => FALSE, 'Parts' => array($alphaRow, $ghostRow, $coreRow, $scheduleOff, $checkOff), 'Notes' => array()) && field($report, 'Notes') === array($ghostNote), json_encode(array(field($report, 'Coverage'), field($report, 'Notes'))));
check('the summary prints the note, & the log holds no warning of the scan\'s for it', strpos($printed, '  '.$ghostNote.$Lol) !== FALSE && logged('/WARNING!!!/') === 0 && logged('/ERROR!!!/') === 0, $printed.json_encode($TestLog));
// A pipeline the tree has, which the Engine did not keep. Its version is read out of the tree's own file & nothing of it is run.
$AcceptedPipelines = array('Alpha' => 'v1.0', 'ClamAV' => 'v9.9.9');
list ($result, $printed) = quiet('gatherCoverage', FALSE);
$clamVersion = (string)field(field(field($result, 2), 1), 'Version');
check('a pipeline of another version than the contract accepts is refused, with the version the tree\'s own file reports', field($result, 1) === FALSE && preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+$/', $clamVersion) === 1 && field(field($result, 2), 1) === array('Part' => 'ClamAV', 'Kind' => 'pipeline', 'Category' => 0, 'State' => 'refused', 'Version' => $clamVersion, 'Note' => 'It reports v'.$clamVersion.' & the contract accepts v9.9.9.'), json_encode(field(field($result, 2), 1)));
$AcceptedPipelines = array('Alpha' => 'v1.0', 'ClamAV' => 'V'.$clamVersion);
list ($result, $printed) = quiet('gatherCoverage', FALSE);
check('one of the version the contract accepts that the Engine did not keep is refused for what it declares', field(field($result, 2), 1) === array('Part' => 'ClamAV', 'Kind' => 'pipeline', 'Category' => 0, 'State' => 'refused', 'Version' => $clamVersion, 'Note' => 'It is the version the contract accepts, & the Engine refused what it declares. The log says why.'), json_encode(field(field($result, 2), 1)));
// Where the parts cannot be listed. A scan needs a scanner pipeline to have begun, so only a fault brings this about, & the scan goes on.
$AcceptedPipelines = array();
$ScannerRuns = 0;
list ($status, $printed) = quiet('performScan', $cover, array('alpha'), '');
list ($read, $state, $running) = readScanState();
$reportText = $read ? (string)file_get_contents($state['ReportPath']) : '';
$report = json_decode($reportText, TRUE);
check('a scan that cannot list the parts goes on, warns once by its name, & its report holds no parts & the reason', $status === 0 && $ScannerRuns === 3 && logged('/^WARNING!!! The scan '.$state['Id'].' could not say what was watching when it began, so its report does not\\. The contract accepts no pipeline, so there is no part to list\\.$/') === 1 && logged('/WARNING!!!/') === 1 && field($report, 'Coverage') === array('Whole' => FALSE, 'Parts' => array(), 'Notes' => array('The contract accepts no pipeline, so there is no part to list.')) && field($report, 'Notes') === array() && preg_match('/"Parts": \\[\\],/', $reportText) === 1, 'status '.$status.' '.json_encode($TestLog));
$AcceptedPipelines = array('Alpha' => 'v1.0');
vanish($ScanStateFile);

// 12. What a change by rule to the rest of protectCore.php showed to be missing from this suite. Every check in this section was added after v0.0.6.
// Documentation/Build/Tests/hrprotect-mutate.py changes each line of every function a suite lifts, & each check here fails under one such change that nothing failed under before.
// Four functions are lifted a second time, into a namespace, so that a call each makes can be stood in for: the wait of a quarter of a second,
// the read of which signals a process ignores, the setting of a handler, the read of when a process began, & the handing on of a scan that could not start.
function answer($value) { return array('answer', $value); }
function cut($text) { return substr($text, 0, 1000).'...'; }
liftFunctionsInto('hooked', $tree.'/protectCore.php', array('readScanState', 'watchForScanSignals', 'startDetachedScan', 'runScanStopCommand'), array('unlink', 'removeFileWithoutFollowing'));
standInFor('hooked', array('file_get_contents', 'pcntl_signal', 'usleep', 'noteScanFailure', 'readProcessStartTime'));
$named = '20261116-120000-0123456789ab';
$longTarget = '/srv/'.str_repeat('t', 1100); $longPath = '/srv/'.str_repeat('p', 1100); $longNotice = 'Notice '.str_repeat('n', 1100); $longLine = 'Line '.str_repeat('l', 1100);
$longLog = '/'.str_repeat('g', 1100).'/test.log'; $longReport = $ReportLoc.'/'.str_repeat('r', 1100).'.json'; $longReason = 'Reason '.str_repeat('s', 1100);
// A folder whose path is longer than the 1000 bytes that are shown of one, with one file in it.
$deep = $base.'/deep/'.implode('/', array_fill(0, 4, str_repeat('d', 250))); fresh($deep); file_put_contents($deep.'/one.txt', 'clean');

// 12a. The command line of a worker.
check('a command line with a gap where its command should be names no worker, & neither does one whose command is no text', workerNamedBy(array(0 => 'protectCore.php', 2 => $named), TRUE) === '' && workerNamedBy(array('protectCore.php', array('--app-scan-worker'), $named), TRUE) === '');
check('an identifier typed with a slash names the worker the identifier names without it', workerNamedBy(array('protectCore.php', '--app-scan-worker', $named.'/'), TRUE) === $named);
$RunningFromCLI = TRUE; $_SERVER['argv'] = $argv;

// 12b. What a scan writes down about itself.
resetScanRecord();
$ScanIdentifier = $named; $ScanScannerNames = array('alpha'); $ScanStartedAt = time(); $ScanTargetPath = $longTarget;
vanish($ScanStateFile);
$saved = saveScanState('running', 0, '');
$written = json_decode((string)@file_get_contents($ScanStateFile), TRUE);
check('a long path is cut in what a scan writes down to be shown, & is kept whole beside it', $saved === array(TRUE, '') && field($written, 'Target') === cut($longTarget) && base64_decode((string)field($written, 'TargetEncoded'), TRUE) === $longTarget, json_encode($saved));
// A count that is no number cannot be written as JSON, which stands in here for whatever json_encode() refuses.
vanish($ScanStateFile); $ScanTally['Read'] = INF; $ScanStateSavedAt = 0;
$saved = saveScanState('running', 0, '');
check('what cannot be written as JSON is not written, & the scan is told so', $saved === array(FALSE, 'What the scan has done could not be written as JSON.') && !file_exists($ScanStateFile) && time() - (int)$ScanStateSavedAt <= 2, json_encode($saved));
$ScanTally['Read'] = 0;
// A scan writes down how far it is when five seconds have passed. The clock is set back here.
$ScanStateSavedAt = time() - 10;
$noted = noteScanProgress();
list ($read, $state, $running) = readScanState();
check('what a scan writes down as it goes says that it is running, with no status & no report yet', $noted === TRUE && $read && $running && $state['Id'] === $named && $state['Phase'] === 'running' && $state['ExitStatus'] === 0 && $state['ReportPath'] === '', json_encode($state));
// A state is read to 1048576 bytes & no further. The padding is inside the JSON, so the last byte of each is the bracket that closes it.
$paddedTo = function ($text, $bytes) { return substr($text, 0, -1).str_repeat(' ', $bytes - strlen($text)).'}'; };
file_put_contents($ScanStateFile, $paddedTo(json_encode($good), 1048576)); $atLimit = readScanState();
file_put_contents($ScanStateFile, $paddedTo(json_encode($good), 1048577)); $overLimit = readScanState();
check('a state of 1048576 bytes is read whole, & one that is a byte longer is cut short & is not believed', $atLimit[0] === TRUE && $atLimit[1] === $good && $overLimit === array(FALSE, array(), FALSE));
check('a state whose Phase is TRUE is not believed', stateWith(array('Phase' => TRUE)) === array(FALSE, array(), FALSE));
// The Engine answers a start time of no ticks where it could not read one. A process that began in the first tick has a time like any other.
file_put_contents($ScanStateFile, json_encode(array_merge($good, array('Phase' => 'running', 'Pid' => getmypid(), 'ProcessStartTime' => 1))));
setHooks(array('readProcessStartTime' => function ($arguments, $count) { return answer(1); }));
$earliest = \hooked\readScanState();
setHooks(array());
check('a scan whose process began in the first tick of the clock is read as running', $earliest[0] === TRUE && $earliest[2] === TRUE);
vanish($ScanStateFile);

// 12c. A signal to end.
$ScanSignalReceived = 0;
$first = noteScanSignal(SIGTERM); $second = noteScanSignal(SIGINT);
check('the first signal to end is noted, & one that follows it is not', $first === TRUE && $second === FALSE && $ScanSignalReceived === SIGTERM);
$ScanSignalReceived = 0;
$ScanSignalsWatched = 'not a list';
$set = watchForScanSignals(TRUE); $watched = $ScanSignalsWatched; $unset = watchForScanSignals(FALSE);
check('what is watched is begun again where it is no list', $set === TRUE && $watched === array(SIGTERM, SIGINT, SIGHUP) && $unset === TRUE && $ScanSignalsWatched === array() && pcntl_signal_get_handler(SIGINT) === SIG_DFL, json_encode($watched));
// Where the signals a process was started ignoring cannot be read, none is taken to be ignored.
setHooks(array('file_get_contents' => function ($arguments, $count) { return answer(FALSE); }));
$set = \hooked\watchForScanSignals(TRUE); $watched = $ScanSignalsWatched; $timesRead = $TestHookCalls['file_get_contents'] ?? 0;
setHooks(array()); watchForScanSignals(FALSE);
check('where the signals a process ignores cannot be read, all three are watched', $set === TRUE && $timesRead === 1 && $watched === array(SIGTERM, SIGINT, SIGHUP), json_encode($watched));
// A handler that cannot be set, & one that cannot be taken away again.
setHooks(array('pcntl_signal' => function ($arguments, $count) { return $arguments[0] === SIGINT ? answer(FALSE) : NULL; }));
$set = \hooked\watchForScanSignals(TRUE); $watched = $ScanSignalsWatched;
check('a signal that cannot be given a handler is not kept as watched, & the scan is told that not every signal is', $set === FALSE && $watched === array(SIGTERM, SIGHUP) && pcntl_signal_get_handler(SIGINT) === SIG_DFL, json_encode($watched));
setHooks(array('pcntl_signal' => function ($arguments, $count) { return $arguments[0] === SIGHUP ? answer(FALSE) : NULL; }));
$unset = \hooked\watchForScanSignals(FALSE);
setHooks(array());
check('a signal that cannot be given back what it does by default is said as well, & nothing is kept as watched', $unset === FALSE && $ScanSignalsWatched === array() && pcntl_signal_get_handler(SIGTERM) === SIG_DFL && pcntl_signal_get_handler(SIGHUP) === 'noteScanSignal');
pcntl_signal(SIGHUP, SIG_DFL);

// 12d. The folders a scan works in.
$openTo = function ($folder) { return $folder.' can be opened by an account other than root. Run -fp as root.'; };
chmod($QuarantineLoc, 0755); chmod($ReportLoc, 0755);
$prepared = prepareScanFolders();
chmod($QuarantineLoc, 0700); chmod($ReportLoc, 0700);
check('where more than one folder cannot be trusted the first is the one named, & no lock is handed back', $prepared === array(FALSE, FALSE, $openTo($QuarantineLoc), FALSE), json_encode($prepared));
$previousMask = umask(0022);
list ($mayStart, $lock, $prepareNotice, $anotherRuns) = prepareScanFolders();
umask($previousMask);
clearstatcache();
check('the two folders a scan stages into are made for root alone, whatever mask the command was started under', $mayStart === TRUE && is_resource($lock) && $prepareNotice === '' && $anotherRuns === FALSE && substr(sprintf('%o', (int)@fileperms($ScanWorkLoc.'/Stage')), -4) === '0700' && substr(sprintf('%o', (int)@fileperms($ScanWorkLoc.'/Scratch')), -4) === '0700');
if (is_resource($lock)) { flock($lock, LOCK_UN); fclose($lock); }
vanish($ScanWorkLoc.'/Stage'); vanish($ScanWorkLoc.'/Scratch');

// 12e. The report of a scan.
resetScanRecord();
$finding = function ($verdict, $path, $lines, $outcome, $identifier, $notice) { return array('Path' => $path, 'Verdict' => $verdict, 'Scanners' => array(), 'Lines' => $lines, 'Outcome' => $outcome, 'QuarantineId' => $identifier, 'Notice' => $notice); };
$ScanFindings = array($finding('infected', $longPath, array('alpha: Bad FOUND'), 'left', '', $longNotice));
$startedAt = mktime(12, 0, 0, 11, 16, 2026);
list ($result, $printed) = quiet('writeScanReport', $longTarget, array('alpha'), $startedAt, 1);
$report = json_decode((string)@file_get_contents((string)field($result, 1)), TRUE);
$reported = field(field($report, 'Findings'), 0);
check('the report of a scan with no name is named for when the scan began, with twelve digits nothing can guess', field($result, 0) === TRUE && preg_match('/^'.preg_quote($ReportLoc.'/Scan-20261116-120000-', '/').'[a-f0-9]{12}\\.json$/D', (string)field($result, 1)) === 1 && $TestLog === array(), json_encode($result));
check('a long path & a long notice are cut in what a report shows, & each path is kept whole beside it', field($report, 'Target') === cut($longTarget) && base64_decode((string)field($report, 'TargetEncoded'), TRUE) === $longTarget && field($reported, 'Path') === cut($longPath) && base64_decode((string)field($reported, 'PathEncoded'), TRUE) === $longPath && field($reported, 'Notice') === cut($longNotice));
// A report that cannot be written as JSON, & one that cannot be put where it goes. A folder is where the second would go.
$ScanIdentifier = $named; $namedReport = $ReportLoc.'/Scan-'.$named.'.json'; vanish($namedReport); $ScanTally['Read'] = INF;
list ($result, $printed) = quiet('writeScanReport', $home, array('alpha'), $startedAt, 0);
check('a report that cannot be written as JSON is error 50003, which does not end the command, & no report is named', $result === array(FALSE, '') && $TestLog === array('ERROR!!! 50003, The report of a scan could not be written to '.$namedReport.'! ') && !file_exists($namedReport), json_encode(array($result, $TestLog)));
$ScanTally['Read'] = 0;
mkdir($namedReport);
list ($result, $printed) = quiet('writeScanReport', $home, array('alpha'), $startedAt, 0);
check('one that cannot be put where it goes is the same error, with the reason', $result === array(FALSE, '') && $TestLog === array('ERROR!!! 50003, The report of a scan could not be written to '.$namedReport.'! The new copy of '.$namedReport.' could not be moved into place.') && scandir($namedReport) === array('.', '..'), json_encode(array($result, $TestLog)));
vanish($namedReport);

// 12f. What a scan prints as it ends, to the letter.
$indent = str_repeat(' ', 14);
$ScanTally = array('Read' => 1, 'Clean' => 2, 'Partial' => 3, 'Infected' => 4, 'Suspicious' => 5, 'Incomplete' => 7, 'Quarantined' => 6, 'Folders' => 8, 'Links' => 9, 'Special' => 10, 'Elsewhere' => 11, 'ScannerRuns' => 12);
$summary = $Lol.'Summary'.$Lol;
foreach (array('Files read', 'Clean', 'Judged by fewer scanners', 'Infected', 'Suspicious', 'Quarantined', 'Not read in full', 'Folders read', 'Links passed over', 'Other things passed over', 'Filesystems not entered', 'Scanner runs') as $rowNumber => $rowLabel) $summary .= '  '.str_pad($rowLabel, 28).($rowNumber + 1).$Lol;
$ScanFindings = array($finding('infected', '/srv/one.bin', array('alpha: Bad FOUND'), 'quarantined', 'Q1', 'Its owner could not be kept.'));
$ScanNotes = array('One note.'); $ScanStopReason = '';
list ($result, $printed) = quiet('printScanSummary', '/reports/Scan-one.json');
check('one finding, one note & a report are each printed under a heading', $result === TRUE && $printed === $Lol.'Findings'.$Lol.'  Infected    /srv/one.bin'.$Lol.$indent.'alpha: Bad FOUND'.$Lol.$indent.'Quarantined as Q1. Its owner could not be kept.'.$Lol.$summary.$Lol.'Notes'.$Lol.'  One note.'.$Lol.$Lol.'The report is at /reports/Scan-one.json'.$Lol.$Lol, $printed);
$ScanFindings = array(
  $finding('infected', '/srv/quarantined', array(), 'quarantined', 'Q2', ''),
  $finding('infected', '/srv/quarantined-with-more', array(), 'quarantined', 'Q3', $longNotice),
  $finding('infected', '/srv/left', array(), 'left', '', ''),
  $finding('suspicious', '/srv/left-with-more', array(), 'left', '', $longNotice),
  $finding('suspicious', '/srv/reported-with-more', array(), 'reported', '', $longNotice),
  $finding('suspicious', '/srv/reported', array(), 'reported', '', ''),
  $finding('incomplete', '/srv/unread', array('It could not be opened.'), 'reported', '', ''),
  $finding('incomplete', $longPath, array($longLine, 'A second line.'), 'reported', '', 'A notice of its own.'));
$ScanNotes = array('The first note.', 'The second note.'); $ScanStopReason = 'The scan was stopped by an administrator.';
list ($result, $printed) = quiet('printScanSummary', '');
$expected = $Lol.'Findings'.$Lol
  .'  Infected    /srv/quarantined'.$Lol.$indent.'Quarantined as Q2.'.$Lol
  .'  Infected    /srv/quarantined-with-more'.$Lol.$indent.'Quarantined as Q3. '.cut($longNotice).$Lol
  .'  Infected    /srv/left'.$Lol.$indent.'It is still there, because it could not be quarantined.'.$Lol
  .'  Suspicious  /srv/left-with-more'.$Lol.$indent.'It is still there, because it could not be quarantined. '.cut($longNotice).$Lol
  .'  Suspicious  /srv/reported-with-more'.$Lol.$indent.cut($longNotice).$Lol
  .'  Suspicious  /srv/reported'.$Lol.$indent.'Left where it is, as config.php says.'.$Lol
  .'  Incomplete  /srv/unread'.$Lol.$indent.'It could not be opened.'.$Lol
  .'  Incomplete  '.cut($longPath).$Lol.$indent.cut($longLine).$Lol.$indent.'A second line.'.$Lol.$indent.'A notice of its own.'.$Lol
  .$summary.$Lol.'Notes'.$Lol.'  The first note.'.$Lol.'  The second note.'.$Lol.$Lol.'The scan was stopped by an administrator.'.$Lol.$Lol;
check('every kind of finding is printed with what was done about it, every long value cut, & with no report none is named', $result === TRUE && $printed === $expected, $printed);
$ScanFindings = $ScanNotes = array(); $ScanStopReason = '';
list ($result, $printed) = quiet('printScanSummary', '');
check('a scan that found nothing & has nothing to add prints its counts under their heading & no other', $result === TRUE && $printed === $summary.$Lol, $printed);

// 12g. A scan of a long path.
$seen = array(); $ScannerRuns = 0;
$ScannerHook = function ($path) use (&$seen) { list ($read, $state, $running) = readScanState(); $seen[] = array($state['Phase'] ?? NULL, $state['ExitStatus'] ?? NULL, $state['ReportPath'] ?? NULL); };
list ($status, $printed) = quiet('performScan', $deep, array('alpha'), '');
$ScannerHook = NULL;
check('what a scan writes down as it begins says that it is running, with no status & no report yet', $status === 0 && $ScannerRuns === 1 && $seen === array(array('running', 0, '')), json_encode($seen));
check('a long path is cut where a scan says what it is scanning', strpos($printed, $Lol.'Scanning '.cut($deep).' with alpha.'.$Lol.$Lol) === 0, substr($printed, 0, 120));
$held = fopen($ScanWorkLoc.'/scan.lock', 'c'); flock($held, LOCK_EX);
list ($status, $printed) = quiet('performScan', $deep, array('alpha'), '');
flock($held, LOCK_UN); fclose($held);
check('& where a scan of it is refused because another is running', $status === 2 && $TestLog === array('WARNING!!! A scan of '.cut($deep).' was refused, because another scan is running, or  --app-coverage --probe  is.'), json_encode($TestLog));

// 12h. A scan started in the background.
$keptLog = $LogFile; $LogFile = $longLog;
vanish($ScanStateFile); $WorkerCalls = $WorkerJobs = array(); $WorkerMode = 'run';
list ($status, $printed) = quiet('startDetachedScan', $deep, 'al/pha');
$job = $WorkerCalls[0] ?? array('', '', '');
check('a job holds the name of the job, the path whole & the scanner as sanitize() left it, & nothing else', $status === 0 && json_decode($WorkerJobs[0] ?? '', TRUE) === array('Id' => $job[1], 'TargetEncoded' => base64_encode($deep), 'Scanner' => 'alpha'), json_encode($WorkerJobs));
check('a long path & a long log are cut where a scan is said to have been started', $printed === $Lol.'The scan '.$job[1].' of '.cut($deep).' was started in the background.'.$Lol.'It has already ended, with status 0.'.$Lol.'Its log is '.cut($longLog).$Lol.$Lol.'  php protectCore.php --app-scan-status    Says how far it is.'.$Lol.'  php protectCore.php --app-scan-stop      Stops it.'.$Lol.$Lol && logged('/^Op-Act: A scan of '.preg_quote(cut($deep), '/').' was started in the background, as '.$job[1].'\\.$/') === 1, $printed);
// From here the wait is stood in for, so nothing sleeps, & what is handed on of a scan that could not start is kept.
$slept = $handedOn = array();
$standIns = array('usleep' => function ($arguments, $count) use (&$slept) { $slept[] = $arguments; return answer(NULL); }, 'noteScanFailure' => function ($arguments, $count) use (&$handedOn) { $handedOn[] = $arguments; return NULL; });
setHooks($standIns);
vanish($ScanStateFile); $WorkerCalls = array();
chmod($ScanWorkLoc, 0755);
list ($status, $printed) = quiet('hooked\\startDetachedScan', $home, 'alpha');
chmod($ScanWorkLoc, 0700);
check('a scan folder another account can open is error 50000, which does not end the command, & nothing is started', $status === 2 && $TestLog === array('ERROR!!! 50000, A scan could not start! '.$openTo($ScanWorkLoc)) && count($WorkerCalls) === 0 && $printed === $Lol.'The scan could not start. '.$openTo($ScanWorkLoc).$Lol.$Lol.'  sudo php protectCore.php -fp    Makes the folders a scan works in & gives each to root.'.$Lol.$Lol, json_encode($TestLog).$printed);
check('the scan that could not start is handed on as one that was to run in the background', $handedOn === array(array($home, $openTo($ScanWorkLoc), TRUE)), json_encode($handedOn));
$handedOn = array(); $WorkerCalls = array(); $WorkerMode = 'refuse';
list ($status, $printed) = quiet('hooked\\startDetachedScan', $home, 'alpha');
check('so is one whose worker could not be started', $status === 2 && $handedOn === array(array($home, 'setsid could not be found.', TRUE)) && $TestLog === array('ERROR!!! 50004, A scan could not be started in the background! setsid could not be found.'), json_encode(array($handedOn, $TestLog)));
$handedOn = $slept = array(); $WorkerCalls = array(); $WorkerMode = 'ignore';
$withdrawn = 'The worker did not take its job within 1 seconds, so the job was withdrawn & nothing will be scanned.';
list ($status, $printed) = quiet('hooked\\startDetachedScan', $home, 'alpha');
check('a worker is waited for a quarter of a second at a time, for $ScanStartWait seconds in all', $status === 2 && $slept === array(array(250000), array(250000), array(250000), array(250000)), json_encode($slept));
check('& so is one whose job was withdrawn, which is said to the letter', $handedOn === array(array($home, $withdrawn, TRUE)) && $TestLog === array('ERROR!!! 50004, A scan could not be started in the background! '.$withdrawn) && $printed === $Lol.'The scan could not be started in the background. The worker did not take its job within 1 seconds.'.$Lol.'The job was withdrawn, so nothing will be scanned.'.$Lol.$Lol && count(glob($ScanWorkLoc.'/job-*.json')) === 0, json_encode(array($handedOn, $TestLog)).$printed);
$handedOn = array(); $WorkerCalls = array(); $WorkerMode = 'take';
list ($status, $printed) = quiet('hooked\\startDetachedScan', $home, 'alpha');
$job = $WorkerCalls[0] ?? array('', '', '');
check('a long folder is cut where the log of a worker is named, & the command hands on no scan that its worker took', $status === 2 && $handedOn === array() && $printed === $Lol.'The scan was not begun. The worker took its job & did not begin the scan within 1 seconds.'.$Lol.'The log of the worker says why. It is named Worker-'.$job[1].', in '.cut(dirname($longLog)).$Lol.$Lol, $printed);
setHooks(array()); $LogFile = $keptLog; $WorkerCalls = array(); $WorkerMode = 'run';

// 12i. The worker of a scan in the background.
$jobFile = $ScanWorkLoc.'/job-'.$named.'.json';
$writeJob = function ($job, $bytes) use ($jobFile, $paddedTo) { file_put_contents($jobFile, $bytes > 0 ? $paddedTo(json_encode($job), $bytes) : json_encode($job)); chmod($jobFile, 0600); };
$subJob = array('Id' => $named, 'TargetEncoded' => base64_encode($home.'/sub'), 'Scanner' => 'alpha');
vanish($ScanStateFile); $writeJob($subJob, 0);
list ($status, $printed) = quiet('runScanWorker', $named.'/');
list ($read, $state, $running) = readScanState();
check('a worker handed an identifier with a slash runs the job the identifier names without it', $status === 0 && $read && $state['Id'] === $named && $state['Detached'] === TRUE && $state['Tally']['Read'] === 4 && !file_exists($jobFile), 'status '.$status);
// A job is read to 65536 bytes & no further. The padding is inside the JSON, so the last byte of each is the bracket that closes it.
vanish($ScanStateFile); $writeJob($subJob, 65536);
list ($status, $printed) = quiet('runScanWorker', $named);
$atLimit = array($status, file_exists($ScanStateFile));
vanish($ScanStateFile); $writeJob($subJob, 65537);
list ($status, $printed) = quiet('runScanWorker', $named);
check('a job of 65536 bytes is run, & one that is a byte longer is cut short & is not', $atLimit === array(0, TRUE) && $status === 2 && !file_exists($ScanStateFile) && $TestLog === array('WARNING!!! A worker was started for a scan & found no job to take, so nothing was scanned.'), json_encode(array($atLimit, $status, $TestLog)));
vanish($jobFile); $writeJob(array_merge($subJob, array('TargetEncoded' => '!'.base64_encode($home.'/sub'))), 0);
list ($status, $printed) = quiet('runScanWorker', $named);
check('a job whose path is not base64 all through names nothing to scan', $status === 2 && !file_exists($ScanStateFile) && $TestLog === array('WARNING!!! A worker was started for a scan & found no job to take, so nothing was scanned.'), json_encode(array($status, $TestLog)));
vanish($jobFile);

// 12j. --app-scan-status, to the letter, from a state written by hand.
$row = function ($label, $text) use ($Lol) { return '  '.str_pad($label, 28).$text.$Lol; };
$began = mktime(9, 5, 7, 11, 16, 2026); $wrote = mktime(21, 30, 9, 11, 17, 2026);
$longScanners = array(str_repeat('a', 600), str_repeat('b', 600));
stateWith(array('Phase' => 'finished', 'ExitStatus' => 3, 'TargetEncoded' => base64_encode($longTarget), 'Scanners' => $longScanners, 'StartedAt' => $began, 'UpdatedAt' => $wrote, 'Tally' => array(), 'LogFile' => $longLog, 'ReportPath' => $longReport, 'StopReason' => $longReason));
list ($status, $printed) = quiet('runScanStatusCommand');
$noCounts = $row('Files read', '0').$row('Infected', '0').$row('Suspicious', '0').$row('Quarantined', '0').$row('Not read in full', '0').$row('Judged by fewer scanners', '0');
check('a scan that ended is shown with when it ended, every long value cut, & each count it did not write down as none', $status === 0 && $printed === $Lol.'No scan is running. The last one, '.$good['Id'].', ended with status 3.'.$Lol.$Lol.$row('Scanned', cut($longTarget)).$row('Scanners', cut(implode(' & ', $longScanners))).$row('Started', 'November 16, 2026, 9:05 am').$row('Ended', 'November 17, 2026, 9:30:09 pm').$noCounts.$row('Log', cut($longLog)).$row('Report', cut($longReport)).$Lol.cut($longReason).$Lol.$Lol, $printed);
stateWith(array('Phase' => 'running', 'Pid' => 4194000, 'ProcessStartTime' => 5, 'TargetEncoded' => '!'.base64_encode('/srv/a'), 'Scanners' => array('alpha', 'second'), 'StartedAt' => $began, 'UpdatedAt' => $wrote, 'Tally' => array('Read' => 7), 'LogFile' => '/var/log/protect.log', 'ReportPath' => '', 'StopReason' => ''));
list ($status, $printed) = quiet('runScanStatusCommand');
check('a scan that died is shown with when it last wrote, & a path that is not base64 all through is shown as nothing', $status === 0 && $printed === $Lol.'No scan is running. The last one, '.$good['Id'].', ended without finishing & wrote no report.'.$Lol.$Lol.$row('Scanned', '').$row('Scanners', 'alpha & second').$row('Started', 'November 16, 2026, 9:05 am').$row('Last wrote', 'November 17, 2026, 9:30:09 pm').$row('Files read', '7').$row('Infected', '0').$row('Suspicious', '0').$row('Quarantined', '0').$row('Not read in full', '0').$row('Judged by fewer scanners', '0').$row('Log', '/var/log/protect.log').$Lol, $printed);

// 12k. --app-scan-stop. A process that sleeps stands in for a scan that is running, & the wait is stood in for, so nothing sleeps here.
$sleeper = proc_open(array('sleep', '30'), array(), $pipes); $sleeperPid = proc_get_status($sleeper)['pid'];
$runningNow = array('Phase' => 'running', 'Pid' => $sleeperPid, 'ProcessStartTime' => readProcessStartTime($sleeperPid), 'ReportPath' => '', 'StopReason' => '');
$askedLine = $Lol.'The scan '.$good['Id'].' was asked to stop.'.$Lol;
$longIdentifier = str_repeat('a', 1100);
stateWith($runningNow); vanish($ScanStopFile);
list ($status, $printed) = quiet('runScanStopCommand', $longIdentifier);
check('a long identifier that names no scan is cut where it is said back', $status === 2 && $printed === $Lol.'The scan that is running is '.$good['Id'].', & not '.cut($longIdentifier).'. Nothing was asked to stop.'.$Lol.$Lol && !file_exists($ScanStopFile), $printed);
$slept = array(); $ScanStopWait = 1;
setHooks(array('usleep' => function ($arguments, $count) use (&$slept) { $slept[] = $arguments; return answer(NULL); }));
list ($status, $printed) = quiet('hooked\\runScanStopCommand', $good['Id'].'/');
check('an identifier typed with a slash asks the scan the identifier names without it', trim((string)@file_get_contents($ScanStopFile)) === $good['Id'] && $TestLog === array('WARNING!!! The scan '.$good['Id'].' was asked to stop.'), json_encode($TestLog));
check('a scan is waited for a quarter of a second at a time, for $ScanStopWait seconds in all, & is then said to be running still', $status === 1 && $slept === array(array(250000), array(250000), array(250000), array(250000)) && $printed === $askedLine.'It is still running a scanner, & stops when that returns. Its process is '.$sleeperPid.'.'.$Lol.$Lol, json_encode($slept).$printed);
// The scan ends while it is waited for: the stand-in for the wait writes down what the scan would have.
setHooks(array('usleep' => function ($arguments, $count) use ($longReport) { if ($count === 2) stateWith(array('Phase' => 'finished', 'ExitStatus' => 3, 'ReportPath' => $longReport)); return answer(NULL); }));
stateWith($runningNow); vanish($ScanStopFile);
list ($status, $printed) = quiet('hooked\\runScanStopCommand', '');
check('a scan that ends while it is waited for is said to have stopped, with its status & its report, a long one cut', $status === 0 && $TestHookCalls['usleep'] === 2 && $printed === $askedLine.'It has stopped, with status 3. Its report is '.cut($longReport).$Lol.$Lol, $printed);
setHooks(array('usleep' => function ($arguments, $count) { stateWith(array('Phase' => 'finished', 'ExitStatus' => 1, 'ReportPath' => '')); return answer(NULL); }));
stateWith($runningNow); vanish($ScanStopFile);
list ($status, $printed) = quiet('hooked\\runScanStopCommand', '');
check('one that wrote no report is said to have stopped, & no report is named', $status === 0 && $printed === $askedLine.'It has stopped, with status 1.'.$Lol.$Lol, $printed);
setHooks(array('usleep' => function ($arguments, $count) { stateWith(array('Id' => '20200101-000000-aaaaaaaaaaaa', 'Phase' => 'finished', 'ExitStatus' => 1)); return answer(NULL); }));
stateWith($runningNow); vanish($ScanStopFile);
list ($status, $printed) = quiet('hooked\\runScanStopCommand', '');
check('where the last scan to end is another, nothing is said of how this one ended', $status === 0 && $printed === $askedLine.'It is no longer running.'.$Lol.$Lol, $printed);
setHooks(array()); $ScanStopWait = 4;
proc_terminate($sleeper); proc_close($sleeper); vanish($ScanStopFile);
vanish($ScanStateFile);

// 13. A scan on a schedule, with the real scan, the real lock & the real folders. Every check in this section was added for v0.0.7.
// Documentation/Build/Tests/test_hrprotect_schedule-cli.php has every case of each function, with a scan that is a stand-in. What is here is what only real scans can show.
// The Engine's applicationTimerState() is a stand-in here, which answers what a check set, because systemd is not running where this runs.
$ScanBatchFiles = 5; $WriteScanReports = TRUE; $ScannerHook = NULL; $ScannerSaysNothing = FALSE; $AcceptedPipelines = array('Alpha' => 'v1.0'); $DefaultVirusScanner = 'alpha';
$firstPath = $base.'/scheduled-first'; $secondPath = $base.'/scheduled-second'; fresh($firstPath); fresh($secondPath);
for ($i = 1; $i <= 7; $i++) file_put_contents($firstPath.'/f'.$i.'.txt', 'clean '.$i);
for ($i = 1; $i <= 3; $i++) file_put_contents($secondPath.'/g'.$i.'.txt', 'clean '.$i);
vanish($ScheduleStateFile);
$timerRuns = array(TRUE, array('Installed' => TRUE, 'Enabled' => TRUE, 'Active' => TRUE, 'Next' => ''));
$noSystemd = array(FALSE, array('Installed' => FALSE, 'Enabled' => FALSE, 'Active' => FALSE, 'Next' => ''));
function reportsHeld() { global $ReportLoc; clearstatcache(TRUE); return count((array)glob($ReportLoc.'/Scan-*.json')); }
function ranSentence($scanned, $asked, $status) { return 'The scan on a schedule scanned '.$scanned.' of '.$asked.' path(s) & ended with status '.$status.'.'; }
function lastReport() { list ($read, $state, $running) = readScanState(); return $read ? json_decode((string)@file_get_contents((string)$state['ReportPath']), TRUE) : array(); }

// 13a. As HRProtect is shipped. Nothing is scanned, & the run says so.
$ScheduledScanPaths = ''; $TimerState = $noSystemd; $reportsBefore = reportsHeld(); $ScannerRuns = 0;
list ($status, $printed) = quiet('runScheduledScanCommand', '');
check('with no path set nothing is scanned, the status is 2 & a warning says why', $status === 2 && $ScannerRuns === 0 && reportsHeld() === $reportsBefore && lockIsFree() && $TestLog === array('WARNING!!! The scan on a schedule scanned nothing. No path is set in --Scheduled Scan Paths-- in config.php.'), json_encode($TestLog));
list ($recordRead, $record) = readScheduleRecord();
clearstatcache();
check('the run is written down all the same, in a file of the scan folder that is root\'s alone', $recordRead === TRUE && $record['ExitStatus'] === 2 && $record['PathsAsked'] === 0 && $record['PathsScanned'] === 0 && fileowner($ScheduleStateFile) === 0 && (fileperms($ScheduleStateFile) & 07777) === 0600 && in_array('schedule.state', scanFolderHolds(), TRUE), json_encode($record));
check('the schedule is still off, & its row says when it last ran', field(scheduleCoverageRow(), 'State') === 'off' && preg_match('/^No path is set in --Scheduled Scan Paths--, so no scan is scheduled\\. It last ran .*, scanned 0 of 0 path\\(s\\) & ended with status 2\\.$/', (string)field(scheduleCoverageRow(), 'Note')) === 1, json_encode(scheduleCoverageRow()));

// 13b. Two paths that are clean, with a timer that is installed, enabled & running.
$ScheduledScanPaths = $firstPath.', '.$secondPath.'/'; $TimerState = $timerRuns; $reportsBefore = reportsHeld(); $ScannerRuns = 0; $scanned = array();
$ScannerHook = function ($path) use (&$scanned) { global $ScanTargetPath, $ScanIdentifier; $scanned[$ScanIdentifier] = $ScanTargetPath; };
list ($status, $printed) = quiet('runScheduledScanCommand', '');
$ScannerHook = NULL;
list ($read, $state, $running) = readScanState();
check('each path the setting names is scanned in turn, by a scan with a name & a report of its own, & a run that found nothing exits 0', $status === 0 && array_values($scanned) === array($firstPath, $secondPath) && count(array_filter(array_keys($scanned), 'scanIdentifierIsValid')) === 2 && $ScannerRuns === 3 && reportsHeld() === $reportsBefore + 2, 'status '.$status.' '.json_encode($scanned).' runs '.$ScannerRuns);
check('it prints what it is about to do, what each scan prints, & how the run went', strpos($printed, $Lol.'Scanning 2 path(s) on the schedule.'.$Lol) === 0 && strpos($printed, 'Scanning '.$firstPath.' with alpha.') !== FALSE && strpos($printed, 'Scanning '.$firstPath.' with alpha.') < strpos($printed, 'Scanning '.$secondPath.' with alpha.') && substr($printed, -strlen($Lol.ranSentence(2, 2, 0).$Lol.$Lol)) === $Lol.ranSentence(2, 2, 0).$Lol.$Lol, $printed);
check('a run that did its work only narrates, & nothing warns', logged('/^Op-Act: '.preg_quote(ranSentence(2, 2, 0), '/').'$/') === 1 && logged('/WARNING!!!/') === 0 && logged('/ERROR!!!/') === 0, json_encode($TestLog));
check('the lock is free again, nothing a scan staged is left, & what is written down of a scan is the last of them', lockIsFree() && !file_exists($ScanWorkLoc.'/Stage') && !file_exists($ScanWorkLoc.'/Scratch') && $read === TRUE && !$running && $state['Phase'] === 'finished' && $state['ExitStatus'] === 0 && base64_decode((string)$state['TargetEncoded'], TRUE) === $secondPath && $state['Detached'] === FALSE, json_encode($state));
list ($recordRead, $record) = readScheduleRecord();
check('the run is written down as two paths asked for & two scanned', $recordRead === TRUE && $record['ExitStatus'] === 0 && $record['PathsAsked'] === 2 && $record['PathsScanned'] === 2 && $record['EndedAt'] >= $record['StartedAt'], json_encode($record));
$parts = (array)field(field(lastReport(), 'Coverage'), 'Parts');
check('each scan kept where the schedule stood as it began, with every other part, & said nothing of coverage', field(field(lastReport(), 'Coverage'), 'Whole') === TRUE && field($parts[count($parts) - 2], 'Part') === 'Scheduled scan' && field($parts[count($parts) - 2], 'State') === 'ready' && field($parts[count($parts) - 1], 'Part') === 'Scheduled check' && strpos($printed, 'Not every part') === FALSE, json_encode($parts));
list ($result, $printedCoverage) = quiet('gatherCoverage', FALSE);
$scheduleNow = field(field($result, 2), 2);
check('--app-coverage then says the schedule is ready, how many paths it scans & how its last run went', field($result, 1) === TRUE && field($scheduleNow, 'State') === 'ready' && preg_match('/^It scans 2 path\\(s\\)\\. It last ran .*, scanned 2 of 2 path\\(s\\) & ended with status 0\\.$/', (string)field($scheduleNow, 'Note')) === 1, json_encode($scheduleNow));

// 13c. The same where systemd is not running, as where another scheduler runs the command. The scans run, & each says the schedule was not watching.
$TimerState = $noSystemd; $ScannerRuns = 0;
list ($status, $printed) = quiet('runScheduledScanCommand', '');
$report = lastReport();
$unableNote = 'Not every part of HRProtect was watching as this scan began. Scheduled scan is unable. Run  --app-coverage  to see each part.';
check('a run nothing HRProtect wrote started scans as any does, & exits with what the scans found', $status === 0 && $ScannerRuns === 3 && logged('/ERROR!!!/') === 0, 'status '.$status.' runs '.$ScannerRuns);
check('each scan says in a note that the schedule was not watching, because HRProtect cannot see what ran it', field(field($report, 'Coverage'), 'Whole') === FALSE && field($report, 'Notes') === array($unableNote) && substr_count($printed, '  '.$unableNote.$Lol) === 2, json_encode(field($report, 'Notes')));
$TimerState = $timerRuns;

// 13d. A file that is not clean in the second path.
file_put_contents($secondPath.'/bad.txt', 'EVIL'); $ScannerRuns = 0;
list ($status, $printed) = quiet('runScheduledScanCommand', '');
list ($recordRead, $record) = readScheduleRecord();
check('a run that found something exits 1, which its unit calls a success, & that is no warning of the run\'s', $status === 1 && $record['ExitStatus'] === 1 && $record['PathsScanned'] === 2 && logged('/^Op-Act: '.preg_quote(ranSentence(2, 2, 1), '/').'$/') === 1 && logged('/^WARNING!!! The scan on a schedule/') === 0 && logged('/^WARNING!!! A scan found .*bad\\.txt infected & left it where it is, as config\\.php says\\.$/') === 1, 'status '.$status.' '.json_encode($TestLog));
vanish($secondPath.'/bad.txt');

// 13e. An entry that is not an absolute path, & a path that is not there. Neither is called clean.
$ScheduledScanPaths = 'relative/entry, '.$base.'/scheduled-gone, '.$firstPath; $ScannerRuns = 0; $reportsBefore = reportsHeld();
list ($status, $printed) = quiet('runScheduledScanCommand', '');
list ($recordRead, $record) = readScheduleRecord();
check('a run that left an entry out & passed a path over scans what it can & exits 3', $status === 3 && $ScannerRuns === 2 && reportsHeld() === $reportsBefore + 1 && $record['ExitStatus'] === 3 && $record['PathsAsked'] === 3 && $record['PathsScanned'] === 1, 'status '.$status.' '.json_encode($record));
check('each is a warning, & so is how the run went', logged('/^WARNING!!! The scan on a schedule was not given every path it was asked for\\. An entry of --Scheduled Scan Paths-- was left out, because it is not an absolute path a scan could be given: relative\\/entry$/') === 1 && logged('/^WARNING!!! The scan on a schedule passed over '.preg_quote($base.'/scheduled-gone', '/').'\\. .*does not exist/') === 1 && logged('/^WARNING!!! '.preg_quote(ranSentence(1, 3, 3), '/').'$/') === 1 && logged('/WARNING!!!/') === 3, json_encode($TestLog));
check('& each is printed where the run met it', strpos($printed, 'left out, because it is not an absolute path a scan could be given: relative/entry'.$Lol) !== FALSE && strpos($printed, 'does not exist') !== FALSE && strpos($printed, $Lol.ranSentence(1, 3, 3).$Lol) !== FALSE, $printed);
$scheduleNow = scheduleCoverageRow();
check('the row of the schedule says an entry is left out, & that the last run scanned one path of three', preg_match('/^It scans 2 path\\(s\\)\\. 1 of its entries cannot be scanned & is left out\\. It last ran .*, scanned 1 of 3 path\\(s\\) & ended with status 3\\.$/', (string)field($scheduleNow, 'Note')) === 1 && field($scheduleNow, 'State') === 'ready', json_encode($scheduleNow));

// 13f. While another scan holds the lock. A run does not wait, & nothing is scanned.
$ScheduledScanPaths = $firstPath.', '.$secondPath; $ScannerRuns = 0; $reportsBefore = reportsHeld();
$held = fopen($ScanWorkLoc.'/scan.lock', 'c'); flock($held, LOCK_EX);
list ($status, $printed) = quiet('runScheduledScanCommand', '');
list ($recordRead, $record) = readScheduleRecord();
check('a run that finds the lock held scans nothing, exits 2 & does not wait', $status === 2 && $ScannerRuns === 0 && reportsHeld() === $reportsBefore && !lockIsFree() && $record['ExitStatus'] === 2 && $record['PathsAsked'] === 2 && $record['PathsScanned'] === 0, 'status '.$status.' '.json_encode($record));
check('each path is refused as a scan is, which is no error, & the run warns that it scanned none', logged('/^WARNING!!! A scan of .* was refused, because another scan is running, or  --app-coverage --probe  is\\.$/') === 2 && logged('/^WARNING!!! '.preg_quote(ranSentence(0, 2, 2), '/').'$/') === 1 && logged('/ERROR!!!/') === 0 && substr_count($printed, 'The scan could not start. '.$lockNotice) === 2, json_encode($TestLog));
flock($held, LOCK_UN); fclose($held);

// 13g. A scan of the run that is asked to stop. The run ends with it, & the second path is not scanned.
$asked = FALSE; $ScannerRuns = 0; $scanned = array(); $reportsBefore = reportsHeld();
$ScannerHook = function ($path) use (&$asked, &$scanned, $ScanStopFile) { global $ScanTargetPath, $ScanIdentifier; $scanned[$ScanIdentifier] = $ScanTargetPath; if ($asked) return; $asked = TRUE; file_put_contents($ScanStopFile, $ScanIdentifier."\n"); };
list ($status, $printed) = quiet('runScheduledScanCommand', '');
$ScannerHook = NULL;
list ($recordRead, $record) = readScheduleRecord();
$stoppedSentence = ranSentence(1, 2, 3).' A scan of it was stopped, & the run ended there.';
check('--app-scan-stop ends the run & not one path of it', $status === 3 && array_values($scanned) === array($firstPath) && $ScannerRuns === 1 && reportsHeld() === $reportsBefore + 1 && $record['ExitStatus'] === 3 && $record['PathsScanned'] === 1 && $ScanWasToldToStop === TRUE, 'status '.$status.' '.json_encode($scanned).' runs '.$ScannerRuns);
check('the scan says it was stopped, & the run says a scan of it was', logged('/^WARNING!!! The scan .* was stopped by an administrator before it had read everything\\.$/') === 1 && logged('/^WARNING!!! '.preg_quote($stoppedSentence, '/').'$/') === 1 && substr($printed, -strlen($Lol.$stoppedSentence.$Lol.$Lol)) === $Lol.$stoppedSentence.$Lol.$Lol && !file_exists($ScanStopFile) && lockIsFree(), json_encode($TestLog));

// 13h. A scan of the run that is sent TERM, as  systemctl stop  sends it. The run ends with it as well.
$sent = FALSE; $ScannerRuns = 0; $scanned = array();
$ScannerHook = function ($path) use (&$sent, &$scanned) { global $ScanTargetPath, $ScanIdentifier; $scanned[$ScanIdentifier] = $ScanTargetPath; if ($sent) return; $sent = TRUE; posix_kill(getmypid(), SIGTERM); };
list ($status, $printed) = quiet('runScheduledScanCommand', '');
$ScannerHook = NULL;
list ($recordRead, $record) = readScheduleRecord();
check('a signal to end stops the scan that is running, which writes its report, & no later path is scanned', $status === 3 && array_values($scanned) === array($firstPath) && $ScannerRuns === 1 && $record['ExitStatus'] === 3 && $record['PathsScanned'] === 1 && logged('/^WARNING!!! The scan .* was sent the signal TERM & stopped before it had read everything\\.$/') === 1 && logged('/^WARNING!!! '.preg_quote($stoppedSentence, '/').'$/') === 1, 'status '.$status.' '.json_encode($TestLog));
check('the run is written down before it ends, the lock is free, & a signal is left to do what it does by default', $recordRead === TRUE && lockIsFree() && $ScanSignalsWatched === array() && pcntl_signal_get_handler(SIGTERM) === SIG_DFL, json_encode($ScanSignalsWatched));
$ScannerRuns = 0;
list ($status, $printed) = quiet('runScheduledScanCommand', '');
check('the next run is not stopped by a signal the last was sent', $status === 0 && $ScannerRuns === 3 && $ScanWasToldToStop === FALSE && $ScanSignalReceived === 0, 'status '.$status.' runs '.$ScannerRuns);

// 13i. What is typed after the command.
list ($recordRead, $recordBefore) = readScheduleRecord(); $ScannerRuns = 0;
list ($status, $printed) = quiet('runScheduledScanCommand', $firstPath);
check('a value typed after it is refused before anything is read, scanned or written down', $status === 2 && $ScannerRuns === 0 && readScheduleRecord() === array(TRUE, $recordBefore) && $TestLog === array('WARNING!!! The command --app-scan-scheduled was refused, because it takes no value & one was typed.') && lockIsFree(), json_encode($TestLog));

// 13j. A timer that is enabled with no path set, as after a release was installed over this one. It is said, & not called off.
$ScheduledScanPaths = ''; $TimerState = $timerRuns;
list ($result, $printedCoverage) = quiet('gatherCoverage', FALSE);
$scheduleNow = field(field($result, 2), 2);
check('coverage is not whole, & the row says each run scans nothing & what switches the timer off', field($result, 1) === FALSE && field($scheduleNow, 'State') === 'unable' && strpos((string)field($scheduleNow, 'Note'), 'Its timer is enabled & --Scheduled Scan Paths-- in config.php is empty, so each run scans nothing.  sudo systemctl disable --now hrprotect-scan.timer  switches it off.') === 0, json_encode($scheduleNow));
$TimerState = $noSystemd; vanish($ScheduleStateFile);

// 14. A check of coverage on a schedule, with the parts, the folders & the lock all real. Every check in this section was added for v0.0.8.
// Documentation/Build/Tests/test_hrprotect_check-cli.php has every case of each function, with what gatherCoverage() says stood in for. What is here is what only the real parts can show.
// The event record is still switched off here, so what a check keeps is seen in the log. Documentation/Build/Tests/test_hrprotect_events-cli.php has the Event Core keep each event.
function partLine($part, $kind, $state, $version, $note) { return rtrim(sprintf('    %-15s %-9s %-9s %-9s %s', $part, $kind, $state, $version, $note)).PHP_EOL; }
function checkedSince() { list ($read, $record, $notice) = readCoverageRecord(); return $read ? date('F j, Y, g:i a', $record['CheckedAt']) : 'never'; }
$ScheduledScanPaths = ''; $TimerState = $noSystemd; $CheckTimer = $checkNotInstalled; $AcceptedPipelines = array('Alpha' => 'v1.0'); $DefaultVirusScanner = 'alpha';
vanish($CoverageStateFile); vanish($ScheduleStateFile);
$headLine = $Lol.'What is watching, as HRProtect 0.0.2 stands on this server.'.$Lol.$Lol.'  Not placed'.$Lol;
$alphaLine = partLine('Alpha', 'scanner', 'ready', '-', 'It is the default scanner.');
$coreLine = partLine('Event Core', 'core', 'off', $standingVersion, '--Record Events-- is FALSE in config.php.');
$scheduleLine = partLine('Scheduled scan', 'timer', 'off', '-', $scheduleOff['Note']);
$everyReady = $Lol.'Every part that is switched on is ready.'.$Lol.$Lol;
$foundReady = 'Op-Act: The check of coverage on a schedule found every part that is switched on ready.';

// 14a. The first check, as HRProtect is shipped, where systemd is not running.
$heldBefore = scanFolderHolds(); $ScannerRuns = 0;
$heldAfter = array_merge($heldBefore, array('coverage.state')); sort($heldAfter);
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('the first check lists every part as --app-coverage does, says it has no earlier one to compare with, & exits 0', $status === 0 && $printed === $headLine.$alphaLine.$coreLine.$scheduleLine.partLine('Scheduled check', 'timer', 'off', '-', $checkOff['Note']).$Lol.'  This check has no earlier one to compare with, so it says nothing of what changed. No check on a schedule has written down what it saw.'.$Lol.$everyReady, $status.' '.json_encode($printed));
check('that is a warning, & then a check that found every part ready', $TestLog === array('WARNING!!! A check of coverage on a schedule had no earlier one to compare with, so it said nothing of what changed. No check on a schedule has written down what it saw.', $foundReady), json_encode($TestLog));
list ($recordRead, $record, $recordNotice) = readCoverageRecord();
clearstatcache();
check('what it saw is written down in the scan folder, in a file that is root\'s alone', $recordRead === TRUE && $record['Whole'] === TRUE && $record['Parts'] === array('Alpha' => 'ready', 'Event Core' => 'off', 'Scheduled scan' => 'off', 'Scheduled check' => 'off') && fileowner($CoverageStateFile) === 0 && (fileperms($CoverageStateFile) & 07777) === 0600 && !in_array('coverage.state', $heldBefore, TRUE) && scanFolderHolds() === $heldAfter, json_encode(array($record, scanFolderHolds())));
check('it ran no scanner, staged nothing & left the lock free', $ScannerRuns === 0 && !file_exists($ScanWorkLoc.'/Stage') && !file_exists($ScanWorkLoc.'/Scratch') && lockIsFree());
check('the row of the check then says when a check last looked, in --app-coverage as well', field(checkCoverageRow(), 'Note') === $checkOff['Note'].' It last looked '.checkedSince().' & found coverage whole.' && field(field(gatherCoverage(FALSE), 2), 3) === checkCoverageRow(), json_encode(checkCoverageRow()));

// 14b. While a scan holds the lock. A check takes none, so it is not kept waiting & says nothing of one.
$heldLock = fopen($ScanWorkLoc.'/scan.lock', 'c'); flock($heldLock, LOCK_EX | LOCK_NB);
$since = checkedSince();
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('a check that runs while the lock of a scan is held looks all the same, & finds nothing changed', $status === 0 && !lockIsFree() && strpos($printed, $Lol.'  No part has stopped watching, & none has begun to, since the last check, on '.$since.'.'.$Lol.$everyReady) !== FALSE && $TestLog === array($foundReady), $status.' '.json_encode($printed));
flock($heldLock, LOCK_UN); fclose($heldLock);

// 14c. A real scan leaves what a check wrote down where it is, & keeps the row of the check in its report.
$recordBefore = (string)file_get_contents($CoverageStateFile); $ScannerRuns = 0;
list ($status, $printed) = quiet('performScan', $cover, array('alpha'), '');
$parts = (array)field(field(lastReport(), 'Coverage'), 'Parts');
check('a scan removes what an earlier scan left in the scan folder, & not what a check wrote down', $status === 0 && $ScannerRuns > 0 && file_get_contents($CoverageStateFile) === $recordBefore, 'status '.$status);
check('its report holds the row of the check with every other part', count($parts) === 4 && field($parts[3], 'Part') === 'Scheduled check' && field($parts[3], 'State') === 'off' && field(field(lastReport(), 'Coverage'), 'Whole') === TRUE, json_encode($parts));

// 14d. The scan on a schedule begins to watch, stops & begins again. systemd is running from here on, & the timer of the check is not installed.
$ScheduledScanPaths = $firstPath; $TimerState = $timerRuns; $since = checkedSince();
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('a schedule that was off & is ready is said to be watching, & the command exits 0', $status === 0 && strpos($printed, $Lol.'  Scheduled scan is watching. It was off at the last check, on '.$since.', & is ready.'.$Lol.$everyReady) !== FALSE && $TestLog === array('WARNING!!! A part is watching that was not. Scheduled scan was off at the last check of coverage, on '.$since.', & is ready.', $foundReady), $status.' '.json_encode($TestLog));
check('the row of the check now says systemd is running & its timer is not installed', strpos((string)field(checkCoverageRow(), 'Note'), 'Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it. It last looked ') === 0 && field(checkCoverageRow(), 'State') === 'off', json_encode(checkCoverageRow()));
$TimerState = array(TRUE, array('Installed' => TRUE, 'Enabled' => TRUE, 'Active' => FALSE, 'Next' => '')); $since = checkedSince();
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
$stoppedNote = 'Its timer is enabled & is not running.  sudo systemctl start hrprotect-scan.timer  starts it.';
check('a timer of the scan that stops running is a part that stopped watching: it is said with what to run, coverage is not whole & the command exits 1', $status === 1 && strpos($printed, $Lol.'  Scheduled scan stopped watching. It was ready at the last check, on '.$since.', & is unable. '.$stoppedNote.$Lol.$Lol.'Coverage is not whole. Scheduled scan is unable.'.$Lol.$Lol) !== FALSE, $status.' '.json_encode($printed));
check('each is a warning', $TestLog === array('WARNING!!! A part stopped watching. Scheduled scan was ready at the last check of coverage, on '.$since.', & is unable. '.$stoppedNote, 'WARNING!!! The check of coverage on a schedule found coverage not whole. Scheduled scan is unable.'), json_encode($TestLog));
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('the next check says it stopped no second time, & says coverage is not whole again', $status === 1 && strpos($printed, 'Scheduled scan stopped watching') === FALSE && $TestLog === array('WARNING!!! The check of coverage on a schedule found coverage not whole. Scheduled scan is unable.'), json_encode($TestLog));
$TimerState = $timerRuns; $since = checkedSince();
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('& a timer that runs again is a part that is watching', $status === 0 && $TestLog === array('WARNING!!! A part is watching that was not. Scheduled scan was unable at the last check of coverage, on '.$since.', & is ready.', $foundReady), json_encode($TestLog));

// 14e. A release installed over this one brings its own config.php, so the paths are empty again & the timer is still enabled. The next check says so.
$ScheduledScanPaths = ''; $since = checkedSince();
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
$emptiedNote = 'Its timer is enabled & --Scheduled Scan Paths-- in config.php is empty, so each run scans nothing.  sudo systemctl disable --now hrprotect-scan.timer  switches it off.';
check('a schedule whose paths were emptied under an enabled timer stopped watching, & the check exits 1', $status === 1 && $TestLog === array('WARNING!!! A part stopped watching. Scheduled scan was ready at the last check of coverage, on '.$since.', & is unable. '.$emptiedNote, 'WARNING!!! The check of coverage on a schedule found coverage not whole. Scheduled scan is unable.'), json_encode($TestLog));
$ScheduledScanPaths = $firstPath;
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);

// 14f. A scanner somebody switched off, & one somebody took out of the contract. Each stopped watching, & no scanner is then ready.
$DefaultVirusScanner = 'beta'; $since = checkedSince();
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
$noneReady = 'No scanner is ready for a scan that names none. --Default Virus Scanner-- in config.php is beta.';
check('a scanner that is no longer the default stopped watching, & with no scanner ready the command exits 1', $status === 1 && $TestLog === array('WARNING!!! A part stopped watching. Alpha was ready at the last check of coverage, on '.$since.', & is off. It is not the default scanner, so a scan runs it only where it is named, or with all.', 'WARNING!!! The check of coverage on a schedule found coverage not whole. '.$noneReady) && strpos($printed, $Lol.'  '.$noneReady.$Lol.'  Alpha stopped watching.') !== FALSE && substr($printed, -strlen($Lol.'Coverage is not whole.'.$Lol.$Lol)) === $Lol.'Coverage is not whole.'.$Lol.$Lol, json_encode($TestLog));
$DefaultVirusScanner = 'alpha';
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
$AcceptedPipelines = array('Ghost' => 'v1.0'); $since = checkedSince();
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('a scanner the contract no longer accepts is said to be no longer a part of this installation, & a part that arrives not installed is not said to have stopped', $status === 1 && $TestLog[0] === 'WARNING!!! A part stopped watching. Alpha was ready at the last check of coverage, on '.$since.', & is no longer a part of this installation.' && count(preg_grep('/A part stopped watching/', $TestLog)) === 1 && strpos($TestLog[1], 'WARNING!!! The check of coverage on a schedule found coverage not whole. Ghost is detached.') === 0 && readCoverageRecord()[1]['Parts'] === array('Ghost' => 'detached', 'Event Core' => 'off', 'Scheduled scan' => 'ready', 'Scheduled check' => 'off'), json_encode($TestLog));
$AcceptedPipelines = array('Alpha' => 'v1.0');
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('put back, it is new to the check & nothing is said of it, & coverage is whole again', $status === 0 && $TestLog === array($foundReady), json_encode($TestLog));

// 14g. The timer of the check itself, once it is enabled & running.
$CheckTimer = array('Installed' => TRUE, 'Enabled' => TRUE, 'Active' => TRUE, 'Next' => 'Thu 2026-12-03 21:00:00 UTC'); $since = checkedSince();
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('a check whose own timer is now enabled & running says that it is watching', $status === 0 && $TestLog === array('WARNING!!! A part is watching that was not. Scheduled check was off at the last check of coverage, on '.$since.', & is ready.', $foundReady) && strpos($printed, partLine('Scheduled check', 'timer', 'ready', '-', 'It looks at every part without being asked. systemd runs it next on Thu 2026-12-03 21:00:00 UTC. It last looked '.$since.' & found coverage whole.')) !== FALSE, json_encode($TestLog));
$CheckTimer = array('Installed' => TRUE, 'Enabled' => TRUE, 'Active' => FALSE, 'Next' => ''); $since = checkedSince();
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('& one whose timer is enabled & not running, run by hand, says that it stopped & that coverage is not whole', $status === 1 && $TestLog === array('WARNING!!! A part stopped watching. Scheduled check was ready at the last check of coverage, on '.$since.', & is unable. Its timer is enabled & is not running.  sudo systemctl start hrprotect-coverage.timer  starts it. It last looked '.$since.' & found coverage whole.', 'WARNING!!! The check of coverage on a schedule found coverage not whole. Scheduled check is unable.'), json_encode($TestLog));
$CheckTimer = $checkNotInstalled;
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);

// 14h. What is typed after the command.
$recordBefore = (string)file_get_contents($CoverageStateFile); $ScannerRuns = 0;
list ($status, $printed) = quiet('runScheduledCoverageCommand', 'probe', FALSE);
check('a value typed after it is refused before anything is looked at or written down', $status === 2 && $TestLog === array('WARNING!!! The command --app-coverage-scheduled was refused, because it takes no value & no flag, & one was typed.') && file_get_contents($CoverageStateFile) === $recordBefore && lockIsFree(), json_encode($TestLog));
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', TRUE);
check('& so is --probe, so no scanner is handed a file by a check on a schedule', $status === 2 && $ScannerRuns === 0 && $TestLog === array('WARNING!!! The command --app-coverage-scheduled was refused, because it takes no value & no flag, & one was typed.') && file_get_contents($CoverageStateFile) === $recordBefore && !file_exists($ScanWorkLoc.'/Stage'), json_encode($TestLog));

// 14i. A scan folder that is not root's alone. The check says what it found & that it could not write it down.
$TimerState = array(TRUE, array('Installed' => TRUE, 'Enabled' => TRUE, 'Active' => FALSE, 'Next' => '')); chmod($ScanWorkLoc, 0750); clearstatcache(TRUE); $since = checkedSince();
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('a check that cannot write down what it saw still says a part stopped watching, & says the next check will say it again', $status === 1 && count($TestLog) === 3 && strpos($TestLog[0], 'WARNING!!! A part stopped watching. Scheduled scan was ready') === 0 && $TestLog[1] === 'WARNING!!! What the check of coverage on a schedule saw could not be written down, so the next check says again what this one said had changed. '.$ScanWorkLoc.' can be opened by an account other than root. Run -fp as root.' && file_get_contents($CoverageStateFile) === $recordBefore, json_encode($TestLog));
chmod($ScanWorkLoc, 0700); clearstatcache(TRUE);
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('& the next check does, & then writes it down', $status === 1 && strpos($TestLog[0], 'WARNING!!! A part stopped watching. Scheduled scan was ready at the last check of coverage, on '.$since) === 0 && readCoverageRecord()[1]['Parts']['Scheduled scan'] === 'unable', json_encode($TestLog));

// 14j. A timer that runs is not a check that looked. The timer of the check is enabled & running, & no check has written anything down.
// Its row is ready & says so to root, the first check that timer starts says the same in what it prints, & the row then says when that check looked.
$ScheduledScanPaths = ''; $TimerState = array(TRUE, array('Installed' => FALSE, 'Enabled' => FALSE, 'Active' => FALSE, 'Next' => '')); vanish($CoverageStateFile);
$CheckTimer = array('Installed' => TRUE, 'Enabled' => TRUE, 'Active' => TRUE, 'Next' => 'Thu 2026-12-03 21:00:00 UTC');
$looksNote = 'It looks at every part without being asked. systemd runs it next on Thu 2026-12-03 21:00:00 UTC.'; $noneWritten = 'No check on a schedule has written down what it saw.';
list ($gathered, $whole, $rows, $notes) = gatherCoverage(FALSE);
check('a check that is ready & has written nothing down says so in its row, & coverage is whole all the same', $gathered === TRUE && $whole === TRUE && count($rows) === 4 && field($rows[3], 'State') === 'ready' && field($rows[3], 'Note') === $looksNote.' '.$noneWritten, json_encode($rows));
list ($status, $printed) = quiet('runScheduledCoverageCommand', '', FALSE);
check('the first check that timer starts prints that row, says it has no earlier one to compare with, & exits 0', $status === 0 && strpos($printed, partLine('Scheduled check', 'timer', 'ready', '-', $looksNote.' '.$noneWritten)) !== FALSE && strpos($printed, $Lol.'  This check has no earlier one to compare with, so it says nothing of what changed. '.$noneWritten.$Lol) !== FALSE, $status.' '.json_encode($printed));
check('& the row then says when that check looked, & no longer that none has', field(checkCoverageRow(), 'Note') === $looksNote.' It last looked '.checkedSince().' & found coverage whole.', json_encode(checkCoverageRow()));
$RunningAsRoot = FALSE; vanish($CoverageStateFile);
check('an account that is not root is told where the timer stands & no more', field(checkCoverageRow(), 'Note') === $looksNote, json_encode(checkCoverageRow()));
$RunningAsRoot = TRUE; $CheckTimer = $checkNotInstalled;
$ScheduledScanPaths = ''; $TimerState = $noSystemd; vanish($ScheduleStateFile); vanish($CoverageStateFile);
chdir($start);
finish('test_hrprotect_detach');
