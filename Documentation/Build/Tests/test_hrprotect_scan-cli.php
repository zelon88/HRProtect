<?php
// HRProtect v1.0.1 on the HRProprietary Engine v5.1.7. The unit suite of the scan in protectCore.php, with scanners that are
// stubs & the real Quarantine pipeline, & of the commands as the kernel hands them over.
//
//   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_hrprotect_scan-cli.php /path/to/HRProtect
//
// The walk, the staging & the judge move, copy & remove files, & the pipeline quarantines them. Every one of those is the
// tree's own code, lifted as the tree has it, & every file it touches is beneath one of the two scratch folders.
// The suite itself removes nothing. Where a check needs a name gone, or a folder begun again, what was there is set aside
// under another name by the library's setAside().
// Three times a tmpfs is mounted beneath the scratch folder & unmounted again, so that a scan meets another filesystem.
// One check swaps a folder for a link while a scan runs, as somebody who could write there would, & one puts another folder
// in the place of the folder a scan is in. One has PHP remember a folder as leading elsewhere, with the library's rememberElsewhere(), which starts mv twice.
// The suite joins names onto a scratch path itself, because it tests names scratchPath() would refuse.
// The event record is switched off here, as --Record Events-- FALSE switches it off. Documentation/Build/Tests/test_hrprotect_events-cli.php has it on.
// Every check is the one the suite held before it was moved onto Documentation/Build/Tests/testlib-cli.php, but for those it says were changed or added for v0.0.3, v0.0.4 or v0.0.5,
// & for section 25, which was written after v0.0.6 for a change by rule to every line of protectCore.php. Section 25 lifts five functions a second time,
// into a namespace, & stands in there for a call each makes, as Documentation/Build/Tests/testlib-cli.php says how.
// Section 24b & four checks of section 25 were added for v0.0.7, which gave the handler one more command & a scan a way to say it was told to stop.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

// The library is the Engine's own, from v0.0.9, & it is the one the tree under test carries, so a suite is held to the Engine it tests.
$treeNamed = isset($argv[1]) ? (string)$argv[1] : '';
if ($treeNamed === '' or !is_file($treeNamed.'/Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Name the tree of HRProtect to test, from the filesystem root. See Documentation/Build/Tests/README_HRPROTECT.txt.'.PHP_EOL); exit(64); }
require $treeNamed.'/Documentation/Build/Tests/testlib-cli.php';

$tree = testTree($treeNamed);
requireContainment();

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

$base = makeFolder(scratchPath('scan'), 0755);
$other = makeFolder(otherPath('scan'), 0755);
// The kernel writes a file by renaming one it finished & removes one by unlinking it. The pipeline removes what it copied & what it purges.
// The staging & the judge remove & rename what they staged. Each is what is under test, & each is handed paths beneath the scratch folders.
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize', 'sanitizePath', 'printableText', 'pathIsTrustedByRoot', 'findAccountDatabaseEntry', 'identifyRunningAccount', 'folderIsHeldForRoot', 'enterFolderWithoutFollowing', 'writeFileWithoutFollowing', 'readFileWithoutFollowing', 'removeFileWithoutFollowing', 'changeOwnerWithoutFollowing', 'readComponentVersion', 'temporaryPathBeside'), array('rename', 'unlink', 'removeFileWithoutFollowing'));
liftFunctions($tree.'/Resources/Pipelines/Quarantine/pipeline.php', array('quarantineIdIsValid', 'copyHandleToNewFile', 'readQuarantineRecord', 'listQuarantinedFiles', 'quarantineIsRootsAlone', 'quarantineFile', 'restoreQuarantinedFile', 'purgeQuarantinedFile', 'operateOnQuarantine'), array('unlink', 'removeFileWithoutFollowing'));
// The four functions of the event record are the Engine's from v0.0.9, & are lifted from where they are.
liftFunctions($tree.'/Resources/Engine/engine.php', array('claimPrivateFolder', 'eventCoreStanding', 'loadEventCore', 'noteEvent'), array());
liftFunctions($tree.'/protectCore.php', array('filesystemKindOf', 'resetScanRecord', 'pipelineShortfall', 'scannerShortfall', 'resolveScanners', 'resolveScanTarget', 'examineScanTarget', 'scanIdentifierIsValid', 'noteScanProgress', 'scanShouldStop', 'stagedNameFor', 'recordUnreadPath', 'stageFileForScan', 'recordScanFinding', 'probeScanner', 'noteScannerHealth', 'judgeStagedSet', 'judgeScanBatch', 'walkScanTarget', 'scanExitStatus', 'eventPathFields'), array('rename', 'rmdir', 'unlink', 'removeFileWithoutFollowing'));

// The stubs. A scanner judges a path by what the files below it hold, & keeps a note of every path it was handed.
$ScannerCalls = array();
$ScannerHook = NULL;
function worstIn($path, $marks) {
  $rank = array('clean' => 0, 'incomplete' => 1, 'suspicious' => 2, 'infected' => 3);
  $worst = 'clean';
  $files = is_dir($path) ? iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)), FALSE) : array($path);
  foreach ($files as $file) { $body = (string)@file_get_contents((string)$file); foreach ($marks as $mark => $verdict) if (strpos($body, $mark) !== FALSE && $rank[$verdict] > $rank[$worst]) $worst = $verdict; }
  return $worst; }
function runVirusScan($pathsToScan, $requestedScanner) {
  global $ScannerCalls, $ScannerHook;
  $path = $pathsToScan[0];
  $ScannerCalls[] = array($requestedScanner, $path, is_dir($path) ? count(glob($path.'/*')) : 1);
  if ($ScannerHook !== NULL) call_user_func($ScannerHook, $path);
  if ($requestedScanner === 'broken') return array(FALSE, FALSE, array('broken'), '', array());
  // After v0.0.6. wordy calls whatever it is handed suspicious, in one line of 1200 bytes.
  if ($requestedScanner === 'wordy') return array(TRUE, FALSE, array(), 'wordy', array($path => array('Verdict' => 'suspicious', 'Lines' => array(str_repeat('w', 1200)))));
  // Four more for v0.0.4. dead leaves everything unfinished, the file of this application's own included. mute does too, & says nothing at all of that file.
  // accuser leaves everything unfinished & calls that file infected. fading judges as beta does until it meets HALF, & leaves that file unfinished.
  if ($requestedScanner === 'mute' && basename($path) === 'hrprotect-scanner-check.txt') return array(FALSE, FALSE, array('mute'), '', array());
  if ($requestedScanner === 'dead' or $requestedScanner === 'mute' or $requestedScanner === 'accuser' or $requestedScanner === 'fading') {
    $verdict = 'incomplete';
    if ($requestedScanner === 'accuser' && basename($path) === 'hrprotect-scanner-check.txt') $verdict = 'infected';
    if ($requestedScanner === 'fading' && basename($path) !== 'hrprotect-scanner-check.txt') $verdict = worstIn($path, array('HALF' => 'incomplete'));
    return array(TRUE, $verdict === 'infected', array(), $requestedScanner, array($path => array('Verdict' => $verdict, 'Lines' => ($verdict === 'clean' ? array() : array(ucfirst($verdict).': '.basename($path)))))); }
  if ($requestedScanner === 'alpha') $verdict = worstIn($path, array('EVIL' => 'infected', 'ODD' => 'suspicious', 'HALF' => 'incomplete'));
  else if ($requestedScanner === 'beta') $verdict = worstIn($path, array('BETA' => 'infected'));
  else if ($requestedScanner === 'flaky') $verdict = is_dir($path) ? 'infected' : 'clean';
  else $verdict = 'clean';
  return array(TRUE, $verdict === 'infected', array(), $requestedScanner, array($path => array('Verdict' => $verdict, 'Lines' => ($verdict === 'clean' ? array() : array(ucfirst($verdict).': '.basename($path)."\x1b[2J"))))); }
function loadPipelineCore($folder) { return array(TRUE, 'operateOnQuarantine'); }
function scannerPipelineFolder($name) { global $Pipelines; foreach ($Pipelines as $folder => $record) if (strtolower($record['Family']) === $name && $record['Kind'] === 'scanner') return $folder; return ''; }
// The Engine's pipelineMayBeOffered(), from its v5.1.0, which scannerShortfall() asks from v0.0.9 of a scanner a scan was refused. The scanner called absent has no tool,
// as it had none here before, & any other is kept back by what a check set in $Approvals for its folder: the approvals that are not current, keyed by name, & whether the record was read.
$Approvals = array();
function pipelineMayBeOffered($folder) { global $Pipelines, $Approvals; if (strtolower((string)$Pipelines[$folder]['Family']) === 'absent') return array(FALSE, array('Absent'), array(), TRUE);
  return isset($Approvals[$folder]) ? array(FALSE, array(), $Approvals[$folder][0], $Approvals[$folder][1]) : array(TRUE, array(), array(), TRUE); }
function scannerIsInstalled($name) { global $Approvals; $folder = scannerPipelineFolder($name); return $folder !== '' && $name !== 'absent' && !isset($Approvals[$folder]); }
// Which scanners were handed the file of this application's own, in order, & how often a scanner was run. Both are for v0.0.4.
function probeCalls() { global $ScannerCalls; $probes = array(); foreach ($ScannerCalls as $call) if (basename($call[1]) === 'hrprotect-scanner-check.txt') $probes[] = $call[0]; return $probes; }
function callsOf($scanner) { global $ScannerCalls; $count = 0; foreach ($ScannerCalls as $call) if ($call[0] === $scanner) $count++; return $count; }
// A scan that is named writes down how far it is. That is Documentation/Build/Tests/test_hrprotect_detach-cli.php's to check, so here it is a stand-in that writes nothing & counts.
$StateSaves = 0;
function saveScanState($scanPhase, $exitStatus, $reportPath) { global $StateSaves; $StateSaves++; return array(TRUE, ''); }
$Pipelines = array('Alpha' => array('Kind' => 'scanner', 'Family' => 'Alpha'), 'Beta' => array('Kind' => 'scanner', 'Family' => 'Beta'), 'Absent' => array('Kind' => 'scanner', 'Family' => 'Absent'), 'Quarantine' => array('Kind' => 'file', 'Family' => 'Quarantine'));
$DefaultVirusScanner = 'alpha';
$KernelFilesystems = array('proc', 'sysfs', 'devtmpfs', 'devpts', 'cgroup2');
$FileActions = array('quarantine', 'report');
$InfectedFileAction = 'quarantine';
$SuspiciousFileAction = 'report';
$MaxScanFindings = 1000;
$ScanBreakerLimit = 3;
$ScanBatchFiles = 8;
$ScanBatchSize = 268435456;

function longPathOf($length) { $path = ''; while (strlen($path) < $length) $path .= '/'.str_repeat('a', min(200, $length - strlen($path) - 1)); return substr($path, 0, $length); }
// Begins a folder again. What was there is set aside, & nothing is removed.
function fresh($path, $mode = 0755, $owner = 'root') { mustBeScratch($path); clearstatcache(TRUE); if (file_exists($path) or is_link($path)) setAside($path); mkdir($path, $mode, TRUE); chmod($path, $mode); chown($path, $owner); chgrp($path, $owner === 'root' ? 'root' : $owner); }
// Makes a name vanish. What it named is set aside, & nothing is removed.
function vanish($path) { mustBeScratch($path); clearstatcache(TRUE); if (file_exists($path) or is_link($path)) setAside($path); }
function put($path, $body, $owner = 'www-data', $mode = 0600) { mustBeScratch($path); file_put_contents($path, $body); chown($path, $owner); chgrp($path, $owner); chmod($path, $mode); }
function scan($target, $scanners, $scanName = '') {
  global $ScannerCalls, $ScanStageDir, $ScanScratchDir, $ScanWorkLoc, $ScanScannerNames, $ScanIdentifier, $TestLog;
  $ScannerCalls = array(); $TestLog = array();
  resetScanRecord();
  // The scanners are named as performScan() names them, which the breaker of v0.0.4 reads. A scan is named only where a check names it.
  $ScanScannerNames = array_values($scanners); $ScanIdentifier = $scanName;
  fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
  ob_start(); $completed = walkScanTarget($target, $scanners); ob_end_clean();
  return $completed; }
function findingsBy($verdict) { global $ScanFindings; $paths = array(); foreach ($ScanFindings as $finding) if ($finding['Verdict'] === $verdict) $paths[] = $finding['Path']; sort($paths); return $paths; }

fresh($base);
$QuarantineLoc = $base.'/Quarantine'; $ReportLoc = $base.'/Reports'; $ScanWorkLoc = $base.'/Scans'; $EventLoc = $base.'/Events';
$ScanStateFile = $ScanWorkLoc.'/scan.state'; $ScanStopFile = $ScanWorkLoc.'/scan.stop';
fresh($QuarantineLoc, 0700); fresh($ReportLoc, 0700); fresh($ScanWorkLoc, 0700); fresh($EventLoc, 0700);
$home = $base.'/home'; fresh($home, 0755, 'www-data');
$start = getcwd();

// 1. Names.
check('a staged name keeps its ending', stagedNameFor('invoice 2026 (final).PDF') === 'invoice_2026__final_.PDF');
check('a staged name holds nothing but safe characters', preg_match('/^[A-Za-z0-9._-]+$/', stagedNameFor("a\nb: c FOUND\x1b[2J/..\\x")) === 1);
check('a staged name never begins with a dash', stagedNameFor('--remove=all') === 'remove_all');
check('a staged name is never nothing or dots', stagedNameFor('') === 'file' && stagedNameFor('.') === 'file' && stagedNameFor('..') === 'file' && stagedNameFor("\xff\xfe") === '__');
check('a long staged name keeps both ends', strlen(stagedNameFor(str_repeat('a', 300).'.tar.gz')) === 120 && substr(stagedNameFor(str_repeat('a', 300).'.tar.gz'), -7) === '.tar.gz');
check('printable text shows no control character', preg_match('/[\x00-\x1F\x7F]/', printableText("a\r\nb\x1b[0m\x00", TRUE)) === 0 && printableText("caf\xc3\xa9", TRUE) === "caf\xc3\xa9" && printableText("bad\xff", TRUE) === 'bad?' && strlen(printableText(str_repeat('x', 3000), TRUE)) === 1003);
check('a C1 control character is replaced', printableText("a\xc2\x9bb", TRUE) === 'a?b');

// 2. What can be scanned.
$rootStatus = lstat('/'); $procStatus = lstat('/proc');
check('the kind of the root filesystem is known', filesystemKindOf($rootStatus['dev']) !== '' && filesystemKindOf($procStatus['dev']) === 'proc' && filesystemKindOf(987654321) === '');
list ($usable, $path, $notice) = resolveScanTarget($home);
check('a folder can be scanned', $usable && $path === $home && $notice === '');
list ($usable, $path, $notice) = resolveScanTarget('/proc/self');
check('a filesystem the kernel fills cannot', !$usable && strpos($notice, 'which the kernel fills') !== FALSE, $notice);
// This check was changed when the suite was moved. Inside Documentation/Build/Tests/contained.sh /dev is a tmpfs bubblewrap made, & not the devtmpfs a machine has,
// so it is /dev/pts, which is devpts in both, that stands here for a second filesystem the kernel fills.
list ($usable, $path, $notice) = resolveScanTarget('/dev/pts');
check('nor can /dev/pts', !$usable && strpos($notice, 'which the kernel fills') !== FALSE, $notice);
list ($usable, $path, $notice) = resolveScanTarget('/dev/shm');
check('the shared memory folder can', $usable, $notice);
list ($usable, $path, $notice) = resolveScanTarget($home.'/missing');
check('a missing path cannot', !$usable && strpos($notice, 'does not exist') !== FALSE);
list ($usable, $path, $notice) = resolveScanTarget('');
check('an empty path cannot', !$usable && strpos($notice, 'Name the file') !== FALSE);
list ($usable, $path, $notice) = resolveScanTarget($home."\0/etc");
check('a path holding a null byte cannot', !$usable);
list ($usable, $path, $notice) = resolveScanTarget($home."\n");
check('a path holding a line break is refused & is not echoed', !$usable && strpos($notice, 'was refused') !== FALSE && strpos($notice, 'home') === FALSE, $notice);
list ($usable, $path, $notice) = resolveScanTarget('phar://'.$home);
check('a stream wrapper is refused', !$usable && strpos($notice, 'was refused') !== FALSE, $notice);
list ($usable, $path, $notice) = resolveScanTarget('file://'.$home);
check('even one that names a file here', !$usable && $path === '', $notice);
symlink($home, $base.'/home-link');
list ($usable, $path, $notice) = resolveScanTarget($base.'/home-link');
check('a link the operator typed is resolved once', $usable && $path === $home);
posix_mkfifo($base.'/pipe', 0600);
list ($usable, $path, $notice) = resolveScanTarget($base.'/pipe');
check('a FIFO cannot', !$usable && strpos($notice, 'neither a file nor a folder') !== FALSE, $notice);

// 3. Scanners.
list ($resolved, $names, $notice) = resolveScanners('');
check('no name means the default', $resolved && $names === array('alpha'));
list ($resolved, $names, $notice) = resolveScanners('ALL');
check('all means every scanner that is installed', $resolved && $names === array('alpha', 'beta') && count(preg_grep('/absent scanner is not installed/', $TestLog)) === 1 && count(preg_grep('/scanner is not installed/', $TestLog)) === 1, implode(',', $names));
list ($resolved, $names, $notice) = resolveScanners('absent');
check('a scanner named alone that is not installed refuses the scan', !$resolved && strpos($notice, 'is not installed') !== FALSE);
list ($resolved, $names, $notice) = resolveScanners('quarantine');
check('a pipeline that is not a scanner is not one', !$resolved && strpos($notice, 'no scanner called') !== FALSE);
list ($resolved, $names, $notice) = resolveScanners("alp\nha; rm");
check('a name is sanitized before it is used', !$resolved && preg_match('/[\n;]/', $notice) === 0, $notice);

// 4. A private folder.
list ($private, $notice) = claimPrivateFolder($base.'/Made');
clearstatcache(); $made = @lstat($base.'/Made');
check('a missing folder is made 0700 for root', $private && is_array($made) && $made['uid'] === 0 && ($made['mode'] & 07777) === 0700, $notice);
chmod($base.'/Made', 0750);
list ($private, $notice) = claimPrivateFolder($base.'/Made');
check('a folder another account could open is refused & left as it is', !$private && (lstat($base.'/Made')['mode'] & 07777) === 0750, $notice);
list ($private, $notice) = claimPrivateFolder($home.'/Private');
check('a folder is never made where another account could replace it', !$private && !file_exists($home.'/Private'), $notice);
symlink($base.'/Made', $base.'/MadeLink');
list ($private, $notice) = claimPrivateFolder($base.'/MadeLink');
check('a link is not a private folder', !$private, $notice);

// 5. Staging one file.
resetScanRecord(); fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
put($home.'/one.txt', 'twelve bytes');
chdir($home); clearstatcache(TRUE); $status = lstat('one.txt');
list ($staged, $notice) = stageFileForScan('one.txt', $status, $home.'/one.txt');
check('a file another account keeps to itself is staged', $staged && count($ScanBatch) === 1 && file_get_contents($ScanBatch[0]['Staged']) === 'twelve bytes' && $ScanBatch[0]['Identity']['Inode'] === $status['ino'] && $ScanBatchLoad === 12, $notice);
$copy = lstat($ScanBatch[0]['Staged']); $folder = lstat($ScanBatch[0]['Folder']);
check('the copy is root\'s & closed to every other account', $copy['uid'] === 0 && ($copy['mode'] & 07777) === 0600 && ($folder['mode'] & 07777) === 0700);
$wrong = $status; $wrong['ino'] = $status['ino'] + 1;
list ($staged, $notice) = stageFileForScan('one.txt', $wrong, $home.'/one.txt');
check('a file that is not the file that was examined is not staged', !$staged && strpos($notice, 'changed as it was opened') !== FALSE && count($ScanBatch) === 1, $notice);
$wrong = $status; $wrong['size'] = 500;
list ($staged, $notice) = stageFileForScan('one.txt', $wrong, $home.'/one.txt');
check('a file shorter than it was is not staged', !$staged && strpos($notice, 'changed while it was being read') !== FALSE && count($ScanBatch) === 1, $notice);
check('nothing is left of a copy that was not whole', count(glob($ScanStageDir.'/*')) === 1);
$wrong = $status; $wrong['size'] = 5;
list ($staged, $notice) = stageFileForScan('one.txt', $wrong, $home.'/one.txt');
check('no more than the size that was examined is copied', $staged && file_get_contents($ScanBatch[1]['Staged']) === 'twelv', $notice);
posix_mkfifo($home.'/fifo', 0600);
$began = microtime(TRUE);
list ($staged, $notice) = stageFileForScan('fifo', $status, $home.'/fifo');
check('a FIFO where a file was examined neither hangs the scan nor is staged', !$staged && microtime(TRUE) - $began < 2, $notice);
symlink('/etc/hostname', $home.'/swapped');
list ($staged, $notice) = stageFileForScan('swapped', $status, $home.'/swapped');
check('a link where a file was examined is not read', !$staged, $notice);
put($home.'/empty.txt', '');
clearstatcache(TRUE); $emptyStatus = lstat('empty.txt');
list ($staged, $notice) = stageFileForScan('empty.txt', $emptyStatus, $home.'/empty.txt');
check('an empty file is staged empty', $staged && filesize($ScanBatch[2]['Staged']) === 0, $notice);
chdir($start); vanish($home.'/fifo'); vanish($home.'/swapped');

// 6. A clean tree costs one run for each batch.
fresh($home, 0755, 'www-data'); mkdir($home.'/deep/deeper', 0755, TRUE);
for ($i = 1; $i <= 30; $i++) put($home.($i % 3 === 0 ? '/deep/deeper' : ($i % 2 === 0 ? '/deep' : '')).'/f'.$i.'.txt', 'clean '.$i);
$completed = scan($home, array('alpha'));
check('a clean tree is clean', $completed && $ScanTally['Read'] === 30 && $ScanTally['Clean'] === 30 && count($ScanFindings) === 0 && $ScanTally['Folders'] === 3, json_encode($ScanTally));
check('thirty clean files in batches of eight cost four runs', count($ScannerCalls) === 4 && $ScanTally['ScannerRuns'] === 4, (string)count($ScannerCalls));
check('nothing is left staged', count(glob($ScanStageDir.'/*')) === 0);
check('the process is left at the filesystem root', getcwd() === '/'); chdir($start);

// 7. Every file that is not clean is found, judged alone, & nothing else is touched.
put($home.'/f1.txt', 'EVIL one'); put($home.'/deep/f8.txt', 'EVIL two'); put($home.'/deep/deeper/f27.txt', 'ODD'); put($home.'/deep/f14.txt', 'HALF');
$InfectedFileAction = 'report';
$completed = scan($home, array('alpha', 'beta'));
check('the infected are found', findingsBy('infected') === array($home.'/deep/f8.txt', $home.'/f1.txt'), json_encode(findingsBy('infected')));
check('the suspicious & the incomplete are found', findingsBy('suspicious') === array($home.'/deep/deeper/f27.txt') && findingsBy('incomplete') === array($home.'/deep/f14.txt'));
check('the tally adds up', $ScanTally['Read'] === 30 && $ScanTally['Clean'] === 26 && $ScanTally['Infected'] === 2 && $ScanTally['Suspicious'] === 1 && $ScanTally['Incomplete'] === 1 && $ScanTally['Quarantined'] === 0, json_encode($ScanTally));
$alone = array();
foreach ($ScannerCalls as $call) if ($call[2] === 1 && !is_dir($call[1])) $alone[] = basename($call[1]);
check('each was handed to a scanner by itself', count(array_intersect(array('f1.txt', 'f8.txt', 'f27.txt', 'f14.txt'), $alone)) === 4, json_encode($alone));
$betaAfterFirst = 0; $seenFolders = array();
foreach ($ScannerCalls as $call) if ($call[0] === 'beta') $betaAfterFirst++;
check('a scanner that called a batch clean is not run again on its halves', $betaAfterFirst === 4, (string)$betaAfterFirst);
check('a reported file is left exactly where it is', file_get_contents($home.'/f1.txt') === 'EVIL one' && lstat($home.'/f1.txt')['uid'] === 33);
check('what a scanner wrote is made safe before it is kept', preg_match('/[\x00-\x1F\x7F]/', implode('', $ScanFindings[0]['Lines'])) === 0 && strpos($ScanFindings[0]['Lines'][0], 'alpha: ') === 0);
check('a finding is logged as a warning & a reported file raises no error', count(preg_grep('/^WARNING!!! A scan found .* infected & left it where it is/', $TestLog)) === 2 && count(preg_grep('/^ERROR/', $TestLog)) === 0);
check('nothing is left staged after findings', count(glob($ScanStageDir.'/*')) === 0);

// 8. Two scanners that each find a different file.
put($home.'/deep/f10.txt', 'BETA only');
$completed = scan($home, array('alpha', 'beta'));
$byPath = array(); foreach ($ScanFindings as $finding) $byPath[$finding['Path']] = $finding['Scanners'];
check('each finding names the scanner that made it', ($byPath[$home.'/deep/f10.txt'] ?? NULL) === array('beta' => 'infected') && ($byPath[$home.'/f1.txt'] ?? NULL) === array('alpha' => 'infected'), json_encode($byPath));
put($home.'/deep/f10.txt', 'clean again');

// 9. Quarantine, through the real pipeline, with what the file was when it was read.
$InfectedFileAction = 'quarantine';
$completed = scan($home, array('alpha'));
clearstatcache(TRUE);
check('the infected are quarantined & the rest are not', !file_exists($home.'/f1.txt') && !file_exists($home.'/deep/f8.txt') && file_exists($home.'/deep/deeper/f27.txt') && file_exists($home.'/deep/f14.txt') && $ScanTally['Quarantined'] === 2);
list ($listed, $records, $unknown) = listQuarantinedFiles($QuarantineLoc);
check('each has a record that holds the verdict & what the scanner said', count($records) === 2 && $records[0]['Details']['Verdict'] === 'infected' && $records[0]['Details']['Scanners'] === array('alpha' => 'infected') && $records[0]['Owner'] === 33 && $records[0]['Mode'] === 0600);
foreach ($records as $record) restoreQuarantinedFile($QuarantineLoc, $record['Id'], '');
check('each goes back', file_get_contents($home.'/f1.txt') === 'EVIL one' && lstat($home.'/deep/f8.txt')['uid'] === 33);

// 10. A file that changes after it was read is left, & that is an error, because it is still there.
$ScannerHook = function ($path) use ($home) { if (!is_dir($path) && basename($path) === 'f1.txt') file_put_contents($home.'/f1.txt', 'EVIL one, & longer now'); };
$completed = scan($home, array('alpha'));
$ScannerHook = NULL;
$left = array(); foreach ($ScanFindings as $finding) if ($finding['Outcome'] === 'left') $left[] = $finding;
check('a file that changed after it was read is not quarantined', count($left) === 1 && $left[0]['Path'] === $home.'/f1.txt' && strpos($left[0]['Notice'], 'changed after it was judged') !== FALSE && file_exists($home.'/f1.txt'), json_encode($left));
check('that raises error 50002 & still counts as infected', count(preg_grep('/^ERROR!!! 50002, A file that is infected could not be quarantined & is still at/', $TestLog)) === 1 && $ScanTally['Infected'] === 2 && $ScanTally['Quarantined'] === 1);
list ($listed, $records, $unknown) = listQuarantinedFiles($QuarantineLoc);
foreach ($records as $record) restoreQuarantinedFile($QuarantineLoc, $record['Id'], '');
put($home.'/f1.txt', 'EVIL one');

// 11. A setting that names no action changes nothing.
$InfectedFileAction = 'shred';
$completed = scan($home, array('alpha'));
check('an action that is not one reports & leaves the file', file_exists($home.'/f1.txt') && file_exists($home.'/deep/f8.txt') && $ScanTally['Quarantined'] === 0 && $ScanFindings[0]['Outcome'] === 'reported' && strpos($ScanFindings[0]['Notice'], 'neither quarantine nor report') !== FALSE);
$InfectedFileAction = 'report';

// 12. A scanner that returns no verdict stops the scan, & nothing it did not judge is called clean.
$completed = scan($home, array('broken'));
check('a scanner with no verdict stops the scan', !$completed && strpos($ScanStopReason, 'returned no verdict') !== FALSE && $ScanTally['Clean'] === 0 && $ScanTally['Incomplete'] === 8 && count($ScannerCalls) === 1, json_encode($ScanTally));
check('that raises error 50001', count(preg_grep('/^ERROR!!! 50001, /', $TestLog)) === 1);
check('nothing is left staged after a stop', count(glob($ScanStageDir.'/*')) === 0);

// 13. A scanner that blames a set & no file in it blames nobody.
$completed = scan($home, array('flaky'));
check('a verdict nobody can be found for accuses nobody', $completed && count($ScanFindings) === 0 && $ScanTally['Clean'] === 30, json_encode($ScanTally));

// 14. The findings limit.
$MaxScanFindings = 2;
$completed = scan($home, array('alpha'));
check('the scan stops at the limit & says so', !$completed && count($ScanFindings) === 2 && strpos($ScanStopReason, 'Maximum Scan Findings') !== FALSE, $ScanStopReason);
$MaxScanFindings = 1000;

// 15. What is passed over, & one file by itself.
symlink('/etc', $home.'/etc-link'); symlink($home.'/f1.txt', $home.'/file-link'); posix_mkfifo($home.'/fifo', 0600);
fresh($other.'/x'); mkdir($home.'/mounted'); list ($mountStatus, $mountSaid) = runCommand(array('mount', '-t', 'tmpfs', '-o', 'mode=0755', 'tmpfs', mustBeScratch($home.'/mounted')));
check('a tmpfs could be mounted beneath what is scanned', $mountStatus === 0, $mountSaid);
put($home.'/mounted/hidden.txt', 'EVIL elsewhere');
$completed = scan($home, array('alpha'));
check('links are counted & never followed', $ScanTally['Links'] === 2 && $ScanTally['Read'] === 30, json_encode($ScanTally));
check('a FIFO is counted & never opened', $ScanTally['Special'] === 1);
check('another filesystem is named & not entered', $ScanTally['Elsewhere'] === 1 && count(preg_grep('/mounted is another filesystem/', $ScanNotes)) === 1 && !in_array($home.'/mounted/hidden.txt', findingsBy('infected'), TRUE));
$completed = scan($home.'/mounted', array('alpha'));
check('it is scanned by naming it', findingsBy('infected') === array($home.'/mounted/hidden.txt'));
// The tmpfs is unmounted, which takes away a filesystem this suite mounted & nothing else, & the folder it was mounted on is set aside.
list ($unmountStatus, $unmountSaid) = runCommand(array('umount', mustBeScratch($home.'/mounted')));
check('& could be unmounted again', $unmountStatus === 0, $unmountSaid);
vanish($home.'/mounted'); vanish($home.'/etc-link'); vanish($home.'/file-link'); vanish($home.'/fifo');
$completed = scan($home.'/f1.txt', array('alpha'));
check('one file is scanned by itself', $ScanTally['Read'] === 1 && $ScanTally['Folders'] === 0 && findingsBy('infected') === array($home.'/f1.txt') && count($ScannerCalls) === 1);

// 16. This application's own folders are never entered, however they are reached.
put($QuarantineLoc.'/20260101-000000-aaaaaaaaaaaa.quarantined', 'EVIL kept', 'root');
// This check was changed for v0.0.3, which keeps a scan out of its own reports & its event record as well. It held two folders & holds four.
put($ReportLoc.'/Scan-20260101-000000-aaaaaaaaaaaa.txt', 'EVIL is a name a report holds', 'root');
put($EventLoc.'/Events-20260101.jsonl', 'EVIL is a name an event holds', 'root');
$completed = scan($base, array('alpha'));
check('the quarantine, the scan folder, the reports & the event record are not scanned', !in_array($QuarantineLoc.'/20260101-000000-aaaaaaaaaaaa.quarantined', findingsBy('infected'), TRUE) && !in_array($ReportLoc.'/Scan-20260101-000000-aaaaaaaaaaaa.txt', findingsBy('infected'), TRUE) && !in_array($EventLoc.'/Events-20260101.jsonl', findingsBy('infected'), TRUE) && count(preg_grep('/own folders/', $ScanNotes)) === 4, json_encode($ScanNotes));
foreach (array('the reports' => $ReportLoc, 'the event record' => $EventLoc) as $ownName => $ownLoc) {
  $completed = scan($ownLoc, array('alpha'));
  check($ownName.' are not scanned by naming them either', $ScanTally['Read'] === 0 && findingsBy('infected') === array() && count(preg_grep('/own folders/', $ScanNotes)) === 1, json_encode($ScanNotes)); }
$completed = scan($QuarantineLoc, array('alpha'));
check('not even by naming one', $ScanTally['Read'] === 0 && count(preg_grep('/own folders/', $ScanNotes)) === 1);
vanish($QuarantineLoc.'/20260101-000000-aaaaaaaaaaaa.quarantined');

// 17. A name built to forge a line is staged under a safe name & reported under its own.
$hostile = "a\nInfected: other\x1b[2J .txt";
put($home.'/'.$hostile, 'EVIL hostile name');
$completed = scan($home, array('alpha'));
check('the file is found under the bytes of its own name', in_array($home.'/'.$hostile, findingsBy('infected'), TRUE));
$handed = array(); foreach ($ScannerCalls as $call) $handed[] = $call[1];
check('no scanner was handed a control character', preg_match('/[\x00-\x1F\x7F]/', implode('', $handed)) === 0);
check('the log holds no control character', preg_match('/[\x00-\x1F\x7F]/', implode('', $TestLog)) === 0);
vanish($home.'/'.$hostile);

// 17b. A folder swapped for a link after it was listed is not entered, & is recorded as unread rather than passed over.
fresh($base.'/swap', 0755, 'www-data'); mkdir($base.'/swap/later'); put($base.'/swap/later/inside.txt', 'EVIL inside');
for ($i = 1; $i <= 9; $i++) put($base.'/swap/n'.$i.'.txt', 'clean '.$i);
$swapped = FALSE;
$ScannerHook = function ($path) use ($base, &$swapped) { if ($swapped) return; $swapped = TRUE; rename($base.'/swap/later', $base.'/swap/later.real'); symlink('/etc', $base.'/swap/later'); };
$completed = scan($base.'/swap', array('alpha'));
$ScannerHook = NULL;
check('a folder swapped for a link is recorded as unread', in_array($base.'/swap/later', findingsBy('incomplete'), TRUE) && $ScanTally['Read'] === 9 && count(findingsBy('infected')) === 0, json_encode(array($ScanTally, findingsBy('incomplete'))));
$handedNames = array(); foreach ($ScannerCalls as $call) $handedNames[] = $call[1];
check('nothing the link led to was read', count(preg_grep('/hostname|passwd/', $handedNames)) === 0);

// 18. A folder that is a link is never walked into, even as the path to scan.
symlink($home.'/deep', $base.'/deep-link');
$completed = scan($base.'/deep-link', array('alpha'));
check('a path that is still a link when the walk begins is recorded as unread', $ScanTally['Read'] === 0 && count(findingsBy('incomplete')) === 1, json_encode($ScanTally));
chdir($start);

// 19. Commands, as the kernel hands them over. Every command but the one that puts a file back is a stub that keeps what it was handed.
$CommandCalls = array();
function runScanCommand($path, $scanner) { global $CommandCalls; $CommandCalls[] = array('scan', $path, $scanner); return 0; }
function runQuarantineCommand($id) { global $CommandCalls; $CommandCalls[] = array('quarantine', $id); return 0; }
function runPurgeCommand($id, $confirmed) { global $CommandCalls; $CommandCalls[] = array('purge', $id, $confirmed); return 0; }
function startDetachedScan($path, $scanner) { global $CommandCalls; $CommandCalls[] = array('detach', $path, $scanner); return 0; }
function runScanWorker($id) { global $CommandCalls; $CommandCalls[] = array('worker', $id); return 3; }
function runScanStatusCommand() { global $CommandCalls; $CommandCalls[] = array('status'); return 0; }
function runScanStopCommand($id) { global $CommandCalls; $CommandCalls[] = array('stop', $id); return 1; }
$RefusedTo = array();
function refuseCommandForUser($command, $user, $entry) { global $CommandCalls, $RefusedTo; $CommandCalls[] = array('refused', $command); $RefusedTo = array($user, $entry); return 1; }
// The two commands of the event record, which v0.0.3 added. Documentation/Build/Tests/test_hrprotect_events-cli.php runs the commands themselves.
function runEventsCommand($days, $severity) { global $CommandCalls; $CommandCalls[] = array('events', $days, $severity); return 0; }
function runEventCommand($id) { global $CommandCalls; $CommandCalls[] = array('event', $id); return 2; }
// The command of coverage, which v0.0.5 added. Documentation/Build/Tests/test_hrprotect_coverage-cli.php runs the command itself.
function runCoverageCommand($typed, $probe) { global $CommandCalls; $CommandCalls[] = array('coverage', $typed, $probe); return 3; }
// The command of the scan on a schedule, which v0.0.7 added. Documentation/Build/Tests/test_hrprotect_schedule-cli.php & Documentation/Build/Tests/test_hrprotect_detach-cli.php run the command itself.
function runScheduledScanCommand($typed) { global $CommandCalls; $CommandCalls[] = array('scheduled', $typed); return 1; }
// The command of the check of coverage on a schedule, which v0.0.8 added. Documentation/Build/Tests/test_hrprotect_check-cli.php & Documentation/Build/Tests/test_hrprotect_detach-cli.php run the command itself.
function runScheduledCoverageCommand($typed, $probe) { global $CommandCalls; $CommandCalls[] = array('check', $typed, $probe); return 1; }
function engineApplicationEntryPoint() { return 'protectCore.php'; }
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('parseArgumentVector'), array());
liftFunctions($tree.'/protectCore.php', array('runRestoreCommand', 'applicationArgumentHandler'), array());
function command($command, $target = '', $second = '') {
  global $CommandCalls, $TestLog;
  $CommandCalls = array(); $TestLog = array();
  ob_start(); $status = applicationArgumentHandler($command, $target, $second); $printed = (string)ob_get_clean();
  return array($status, $printed); }
$EngineActive = TRUE; $RunningAsRoot = TRUE;
$typed = '/Srv/Mixed Case/[x] (1) & more.PHP';
list ($status, $printed) = command('--app-scan', $typed, 'ClamAV');
check('a path reaches its command exactly as it was typed', $status === 0 && $CommandCalls === array(array('scan', $typed, 'ClamAV')), json_encode($CommandCalls));
foreach (array("line\nbreak" => 'a line break', "nul\0byte" => 'a null byte', "esc\x1b[2J" => 'an escape', 'phar:///srv/x.phar' => 'a stream', '1ab://x' => 'a stream named with a digit', longPathOf(PHP_MAXPATHLEN - 1) => 'a path longer than PHP opens') as $refused => $why) {
  list ($status, $printed) = command('--app-scan', $refused, 'all');
  check('a command is not run with '.$why, $status === 2 && $CommandCalls === array() && strpos($printed, 'was refused') !== FALSE && preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $printed) === 0 && count(preg_grep('/WARNING!!! The command --app-scan was refused, because what followed it/', $TestLog)) === 1, 'status '.$status.', '.count($CommandCalls).' call(s)');
  list ($status, $printed) = command('--app-restore', '20261116-064500-0123456789ab', $refused);
  check('nor with '.$why.' as its second target', $status === 2 && $CommandCalls === array() && strpos($printed, 'was refused') !== FALSE, 'status '.$status.', '.count($CommandCalls).' call(s)'); }
foreach (array('--app-scan.php', '--app-scan;', '--app-(scan)', '--app-scan-', '--app-scan/', '-app-scan', 'app-scan') as $almost) {
  list ($status, $printed) = command($almost, $home, '');
  check($almost.' is not a command, though sanitize() would make one of it', $status === 2 && $CommandCalls === array() && strpos($printed, 'What was typed is not a command.') !== FALSE && count(preg_grep('/WARNING!!! A command beginning --app was refused/', $TestLog)) === 1, 'status '.$status.', '.count($CommandCalls).' call(s)'); }
list ($status, $printed) = command('--app-nothing', $home, '');
check('a command HRProtect does not have is named & not run', $status === 2 && $CommandCalls === array() && strpos($printed, 'HRProtect has no --app-nothing command.') !== FALSE);
list ($status, $printed) = command('--app-purge', '-y', '--YES');
check('-y is never a target', $status === 0 && $CommandCalls === array(array('purge', '', FALSE)), json_encode($CommandCalls));
list ($status, $printed) = command('--app-quarantine', '20261116-064500-0123456789ab', '');
check('each command is handed its own target', $status === 0 && $CommandCalls === array(array('quarantine', '20261116-064500-0123456789ab')));
// --detach is read from the command line itself, wherever it was typed after the path, & is never a target.
$_SERVER['argv'] = array('protectCore.php', '--app-scan', $home, '--detach');
list ($status, $printed) = command('--app-scan', $home, '--detach');
check('--detach starts the scan in the background, & is not taken for a scanner', $status === 0 && $CommandCalls === array(array('detach', $home, '')), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-scan', $home, 'all', '--DETACH');
list ($status, $printed) = command('--app-scan', $home, 'all');
check('--detach is read in any case, after a scanner', $status === 0 && $CommandCalls === array(array('detach', $home, 'all')), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-scan', $home, 'all');
list ($status, $printed) = command('--app-scan', $home, 'all');
check('without --detach a scan runs in the foreground', $status === 0 && $CommandCalls === array(array('scan', $home, 'all')), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-scan-status', '--detach');
list ($status, $printed) = command('--app-scan-status', '--detach', '');
check('--detach means nothing to another command', $status === 0 && $CommandCalls === array(array('status')));
$_SERVER['argv'] = array('protectCore.php', '--app-scan-stop', '20261116-064500-0123456789ab');
list ($status, $printed) = command('--app-scan-stop', '20261116-064500-0123456789ab', '');
check('the stop command is handed its identifier, & its status is the command\'s', $status === 1 && $CommandCalls === array(array('stop', '20261116-064500-0123456789ab')));
list ($status, $printed) = command('--app-scan-worker', '20261116-064500-0123456789ab', '');
check('the worker is answered, though it is not listed', $status === 3 && $CommandCalls === array(array('worker', '20261116-064500-0123456789ab')));
list ($status, $printed) = command('--app-nothing', $home, '');
check('& is not named among the commands an operator may type', strpos($printed, '--app-scan-status') !== FALSE && strpos($printed, '--app-scan-stop') !== FALSE && strpos($printed, 'app-scan-worker') === FALSE);
// A flag is typed last. The kernel hands over the two values after the command, so a value typed after a flag would be lost, & no command is run with one.
foreach (array(array('--app-scan', $home, '--detach', 'all'), array('--app-scan', '--detach', $home), array('--app-purge', '-y', '20261116-064500-0123456789ab'), array('--app-scan', $home, 'all', '--yes', '--detach', 'extra'), array('--app-restore', '20261116-064500-0123456789ab', '-Y', '/srv')) as $typedVector) {
  $_SERVER['argv'] = array_merge(array('protectCore.php'), $typedVector);
  list ($status, $printed) = command($typedVector[0], $typedVector[1] ?? '', $typedVector[2] ?? '');
  check('a command is not run with a value typed after a flag: '.implode(' ', array_slice($typedVector, 0, 1)).' '.(count($typedVector) - 1).' argument(s)', $status === 2 && $CommandCalls === array() && strpos($printed, '-y, --detach & --probe are typed last') !== FALSE && count(preg_grep('/WARNING!!! The command '.$typedVector[0].' was refused, because something was typed after a flag/', $TestLog)) === 1, 'status '.$status.' '.json_encode($CommandCalls)); }
foreach (array(array('--app-purge', '20261116-064500-0123456789ab', '-y', '--YES'), array('--app-scan', $home, 'all', '--detach', '-y'), array('--app-scan=/srv/x', 'all', '--detach')) as $typedVector) {
  $_SERVER['argv'] = array_merge(array('protectCore.php'), $typedVector);
  list ($status, $printed) = command(explode('=', $typedVector[0])[0], $typedVector[1], in_array(strtolower($typedVector[2]), array('-y', '--detach'), TRUE) ? '' : $typedVector[2]);
  check('flags typed last, in any number & any case, refuse nothing: '.implode(' ', array_slice($typedVector, 2)), count($CommandCalls) === 1 && strpos($printed, 'typed last') === FALSE, json_encode($CommandCalls)); }
$_SERVER['argv'] = array('protectCore.php', '--app-scan', $home, '-y');
list ($status, $printed) = command('--app-scan', $home, '-y');
check('-y is a flag & does not ask for the background', $status === 0 && $CommandCalls === array(array('scan', $home, '')), json_encode($CommandCalls));
// A flag is only what sanitize() leaves alone. Something that merely begins as one is a value, & a value where a scanner goes is the scanner's to refuse.
$_SERVER['argv'] = array('protectCore.php', '--app-scan', $home, '--detach.php');
list ($status, $printed) = command('--app-scan', $home, '--detach.php');
check('--detach.php is not --detach', $CommandCalls === array(array('scan', $home, '--detach.php')), json_encode($CommandCalls));
$_SERVER['argv'] = $argv;
$RunningAsRoot = FALSE;
list ($status, $printed) = command('--app-scan-worker', '20261116-064500-0123456789ab', '');
check('the worker is root\'s alone, as every command is', $status === 1 && $CommandCalls === array(array('refused', '--app-scan-worker')));
list ($status, $printed) = command('--app-scan', $home, '');
check('only root is handed a command', $status === 1 && $CommandCalls === array(array('refused', '--app-scan')), json_encode($CommandCalls));
$RunningAsRoot = TRUE; $EngineActive = FALSE;
list ($status, $printed) = command('--app-scan', $home, '');
check('no command runs without the Engine', $status === 1 && $CommandCalls === array() && strpos($printed, 'needs the Engine') !== FALSE);
$EngineActive = TRUE;

// 20. Putting a file back, into a folder that was typed. A folder that is refused must never be taken to mean the folder the file came from.
fresh($base.'/back', 0755); fresh($base.'/elsewhere', 0755); put($base.'/back/kept.txt', 'EVIL kept', 'root');
$InfectedFileAction = 'quarantine';
$completed = scan($base.'/back', array('alpha'));
list ($listed, $records, $unknown) = listQuarantinedFiles($QuarantineLoc);
$keptId = count($records) === 1 ? $records[0]['Id'] : '';
check('one file is quarantined to put back', $keptId !== '' && !file_exists($base.'/back/kept.txt'));
foreach (array($base."/else\nwhere" => 'a line break', 'phar://'.$base.'/elsewhere' => 'a stream', 'file://'.$base.'/elsewhere' => 'a stream that names the folder') as $refused => $why) {
  ob_start(); $status = runRestoreCommand($keptId, $refused); $printed = (string)ob_get_clean(); clearstatcache(TRUE);
  check('a folder holding '.$why.' is refused, & the file goes nowhere', $status === 2 && strpos($printed, 'was refused') !== FALSE && !file_exists($base.'/back/kept.txt') && !file_exists($base.'/elsewhere/kept.txt') && file_exists($QuarantineLoc.'/'.$keptId.'.quarantined'), 'status '.$status); }
ob_start(); $status = runRestoreCommand($keptId, $base.'/missing'); $printed = (string)ob_get_clean();
check('a folder that does not exist is named & not made', $status === 2 && strpos($printed, 'is not a folder.') !== FALSE && !file_exists($base.'/missing'));
chdir($base);
ob_start(); $status = runRestoreCommand($keptId, 'elsewhere'); $printed = (string)ob_get_clean(); clearstatcache(TRUE);
chdir($start);
check('a folder typed as it stands from where the operator is, is used', $status === 0 && file_get_contents($base.'/elsewhere/kept.txt') === 'EVIL kept' && !file_exists($base.'/back/kept.txt'), 'status '.$status.' '.trim($printed));

// 22. The two commands of the event record are handed over as the others are. These four checks were added for v0.0.3.
list ($status, $printed) = command('--app-events', '7', 'high');
check('--app-events is handed its days & its severity', $status === 0 && $CommandCalls === array(array('events', '7', 'high')), json_encode($CommandCalls));
list ($status, $printed) = command('--app-events');
check('--app-events with nothing after it is handed nothing, twice', $status === 0 && $CommandCalls === array(array('events', '', '')), json_encode($CommandCalls));
list ($status, $printed) = command('--app-event', 'E20261116-153000-0123456789ab');
check('--app-event is handed its identifier, & what it returns is the status', $status === 2 && $CommandCalls === array(array('event', 'E20261116-153000-0123456789ab')), json_encode($CommandCalls));
$RunningAsRoot = FALSE;
list ($status, $printed) = command('--app-events', '7', '');
check('neither is run for anybody but root', $status === 1 && $CommandCalls === array(array('refused', '--app-events')), json_encode($CommandCalls));
$RunningAsRoot = TRUE;
// 23. A scanner that is not working is set aside. Every check from here on was added for v0.0.4.
// dead leaves everything unfinished. mute leaves everything unfinished & says nothing at all of the file of this application's own.
// accuser leaves everything unfinished & calls that file infected. alpha judges that file as it judges any other.
$scanName = '20261118-120000-0123456789ab';
$asideReason = 'It left 3 file(s) in a row unfinished, & then could not judge a file of this application\'s own.';
$actionBefore = $InfectedFileAction;
$InfectedFileAction = 'report';
fresh($base.'/breaker', 0755, 'www-data');
for ($i = 1; $i <= 10; $i++) put($base.'/breaker/f'.sprintf('%02d', $i).'.txt', 'clean '.$i);

// 23a. The file of this application's own, by itself.
resetScanRecord(); $ScannerCalls = array(); $TestLog = array();
fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
$probeSeen = array();
$ScannerHook = function ($path) use (&$probeSeen) { clearstatcache(TRUE); $status = @lstat($path); $probeSeen = array('Path' => $path, 'Body' => (string)@file_get_contents($path), 'Mode' => is_array($status) ? ($status['mode'] & 07777) : -1, 'Owner' => is_array($status) ? $status['uid'] : -1, 'FolderMode' => (int)@fileperms(dirname($path)) & 07777, 'Names' => @scandir(dirname($path)), 'Cwd' => getcwd()); };
// The process is somewhere else first, so that being at the filesystem root afterwards is the function's doing.
chdir($base);
$probed = probeScanner('alpha');
$ScannerHook = NULL;
check('a scanner that is working judges the file of this application\'s own, & calls it clean', $probed === array(TRUE, TRUE, 'clean'), json_encode($probed));
check('the file is alone in a folder of its own in the Stage folder, both root\'s alone, & holds one sentence', field($probeSeen, 'Path') === $ScanStageDir.'/probe-000000001/hrprotect-scanner-check.txt' && field($probeSeen, 'Body') === 'This file was made by HRProtect to learn whether a scanner is working. It holds nothing else.'.PHP_EOL && field($probeSeen, 'Mode') === 0600 && field($probeSeen, 'Owner') === 0 && field($probeSeen, 'FolderMode') === 0700 && field($probeSeen, 'Names') === array('.', '..', 'hrprotect-scanner-check.txt'), json_encode($probeSeen));
check('the scanner is run from the filesystem root, & the run is counted', $base !== '/' && field($probeSeen, 'Cwd') === '/' && $ScanTally['ScannerRuns'] === 1 && $ScannerCalls === array(array('alpha', $ScanStageDir.'/probe-000000001/hrprotect-scanner-check.txt', 1)), json_encode($ScannerCalls));
check('the file & its folder are gone again', scandir($ScanStageDir) === array('.', '..'));
check('a scanner that leaves it unfinished has not judged it', probeScanner('dead') === array(TRUE, FALSE, 'incomplete'));
check('nor has one that says nothing of it, & that is no error', probeScanner('mute') === array(TRUE, FALSE, '') && probeScanner('broken') === array(TRUE, FALSE, '') && $TestLog === array(), json_encode($TestLog));
check('a scanner that calls it infected has judged it, & nothing is done about the file', probeScanner('accuser') === array(TRUE, TRUE, 'infected') && $ScanFindings === array() && $ScanTally['Infected'] === 0 && $ScanTally['Quarantined'] === 0);
check('each was handed a folder of its own, & nothing is left of any', $ScanTally['ScannerRuns'] === 5 && scandir($ScanStageDir) === array('.', '..') && field(field($ScannerCalls, 4), 1) === $ScanStageDir.'/probe-000000005/hrprotect-scanner-check.txt', json_encode($ScannerCalls));
$callsBefore = count($ScannerCalls);
$ScanStageDir = $base.'/no-such-folder';
check('where the file cannot be made the scanner is asked nothing, & the answer says the file was not made', probeScanner('alpha') === array(FALSE, FALSE, '') && count($ScannerCalls) === $callsBefore && $ScanTally['ScannerRuns'] === 5 && !file_exists($base.'/no-such-folder'));
$ScanStageDir = '';
check('nor is it made where a scan has no Stage folder', probeScanner('alpha') === array(FALSE, FALSE, '') && count($ScannerCalls) === $callsBefore && !file_exists('/probe-000000007'));
resetScanRecord(); $ScannerCalls = array();
$ScanStageDir = $ScanWorkLoc.'/Stage'; $ScanTally = array('Read' => 0);
check('a tally that holds no count of runs is left as it is', probeScanner('alpha') === array(TRUE, TRUE, 'clean') && $ScanTally === array('Read' => 0) && count($ScannerCalls) === 1);
$ScanTally = 'not a tally';
check('& so is a tally that is no list', probeScanner('alpha') === array(TRUE, TRUE, 'clean') && $ScanTally === 'not a tally' && scandir($ScanStageDir) === array('.', '..'));
chdir($start);

// 23b. The count, by itself.
resetScanRecord(); $ScannerCalls = array(); $TestLog = array();
fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
$ScanScannerNames = array('alpha', 'dead'); $ScanIdentifier = $scanName;
$answers = array();
for ($i = 0; $i < 10; $i++) $answers[] = noteScannerHealth('dead', 'incomplete', FALSE);
check('a set left unfinished says nothing of the scanner, however many', $answers === array_fill(0, 10, array(TRUE, TRUE)) && $ScannerCalls === array() && $ScanScannerHealth === array('dead' => array('Unfinished' => 0, 'ProbeAfter' => 3)), json_encode($ScanScannerHealth));
$answers = array(noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'clean', TRUE), noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'infected', TRUE), noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'suspicious', TRUE));
check('a single file it finished begins the count again, whatever it called the file', $answers === array_fill(0, 9, array(TRUE, TRUE)) && $ScannerCalls === array() && $ScanScannerHealth['dead'] === array('Unfinished' => 0, 'ProbeAfter' => 3), json_encode($ScanScannerHealth));
$answers = array(noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'incomplete', FALSE), noteScannerHealth('dead', 'clean', FALSE), noteScannerHealth('dead', 'incomplete', TRUE));
check('two in a row are not yet three, & a set between them neither counts nor begins the count again', $answers === array_fill(0, 4, array(TRUE, TRUE)) && $ScannerCalls === array() && $ScanScannersSetAside === array() && $ScanScannerHealth['dead']['Unfinished'] === 2 && $TestLog === array(), json_encode($ScanScannerHealth));
check('the third hands it the file, & a scanner that cannot judge it may not run again', noteScannerHealth('dead', 'incomplete', TRUE) === array(TRUE, FALSE) && probeCalls() === array('dead') && $ScanScannersSetAside === array('dead' => $asideReason), json_encode($ScanScannersSetAside));
check('with another scanner left that is a warning that names the scan, & a note in its report', $TestLog === array('WARNING!!! The dead scanner is not working & was set aside by the scan '.$scanName.', which goes on without it. '.$asideReason) && $ScanNotes === array('The dead scanner was set aside. '.$asideReason) && $ScanStopReason === '', json_encode($TestLog));
check('a scanner that was set aside is not handed the file again, & still may not run', noteScannerHealth('dead', 'incomplete', TRUE) === array(TRUE, FALSE) && noteScannerHealth('dead', 'clean', TRUE) === array(TRUE, FALSE) && noteScannerHealth('dead', 'incomplete', FALSE) === array(TRUE, FALSE) && probeCalls() === array('dead') && count($TestLog) === 1 && count($ScanNotes) === 1);
$answers = array(noteScannerHealth('alpha', 'incomplete', TRUE), noteScannerHealth('alpha', 'incomplete', TRUE), noteScannerHealth('alpha', 'incomplete', TRUE));
check('a scanner that judges the file is working, & is asked again only after twice as many', $answers === array_fill(0, 3, array(TRUE, TRUE)) && probeCalls() === array('dead', 'alpha') && $ScanScannerHealth['alpha'] === array('Unfinished' => 0, 'ProbeAfter' => 6) && !isset($ScanScannersSetAside['alpha']) && count($TestLog) === 1, json_encode($ScanScannerHealth));
for ($i = 0; $i < 5; $i++) noteScannerHealth('alpha', 'incomplete', TRUE);
check('five more are not yet six', probeCalls() === array('dead', 'alpha') && $ScanScannerHealth['alpha'] === array('Unfinished' => 5, 'ProbeAfter' => 6));
noteScannerHealth('alpha', 'incomplete', TRUE);
check('the sixth asks again, & then it is twelve', probeCalls() === array('dead', 'alpha', 'alpha') && $ScanScannerHealth['alpha'] === array('Unfinished' => 0, 'ProbeAfter' => 12) && count($TestLog) === 1);
$TestLog = array();
$ScanScannerNames = array('dead', 'mute');
$answers = array(noteScannerHealth('mute', 'incomplete', TRUE), noteScannerHealth('mute', 'incomplete', TRUE), noteScannerHealth('mute', 'incomplete', TRUE));
check('the last scanner left may not run either, once it cannot judge the file', $answers === array(array(TRUE, TRUE), array(TRUE, TRUE), array(TRUE, FALSE)) && probeCalls() === array('dead', 'alpha', 'alpha', 'mute') && $ScanScannersSetAside === array('dead' => $asideReason, 'mute' => $asideReason), json_encode($answers));
check('that stops the scan with error 50006, which names the scan, & says nothing was called clean', $TestLog === array('ERROR!!! 50006, The mute scanner is not working & no other was running, so the scan '.$scanName.' was stopped! '.$asideReason) && $ScanStopReason === 'The mute scanner is not working & no other was running, so the scan stopped. Nothing it had not judged was called clean.' && $ScanNotes === array('The dead scanner was set aside. '.$asideReason, 'The mute scanner was set aside. '.$asideReason), json_encode($TestLog));
resetScanRecord(); $ScannerCalls = array(); $TestLog = array();
$ScanStageDir = $base.'/no-such-folder'; $ScanScannerNames = array('dead'); $ScanIdentifier = $scanName;
$answers = array(noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'incomplete', TRUE));
check('where the file cannot be made no scanner is set aside for it, a warning says so, & it is asked again after twice as many', $answers === array_fill(0, 3, array(TRUE, TRUE)) && $ScannerCalls === array() && $ScanScannersSetAside === array() && $ScanStopReason === '' && $ScanNotes === array() && $ScanScannerHealth['dead'] === array('Unfinished' => 0, 'ProbeAfter' => 6) && $TestLog === array('WARNING!!! The dead scanner left 3 file(s) in a row unfinished, & the scan '.$scanName.' could not make the file it would have handed it to learn whether it is working. The scanner is still run.'), json_encode($TestLog));
// A report holds fifty notes & no more, & a scanner is set aside whether or not its report can be told.
resetScanRecord(); $ScannerCalls = array(); $TestLog = array();
fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
$ScanScannerNames = array('alpha', 'dead', 'mute'); $ScanIdentifier = $scanName;
$ScanNotes = array_fill(0, 49, 'A note.');
for ($i = 0; $i < 3; $i++) noteScannerHealth('dead', 'incomplete', TRUE);
check('a report that holds forty-nine notes has room for one more', count($ScanNotes) === 50 && $ScanNotes[49] === 'The dead scanner was set aside. '.$asideReason, (string)count($ScanNotes));
for ($i = 0; $i < 3; $i++) noteScannerHealth('mute', 'incomplete', TRUE);
check('a report that holds fifty is told no more, & the scanner is set aside & warned of all the same', count($ScanNotes) === 50 && $ScanNotes[49] === 'The dead scanner was set aside. '.$asideReason && array_keys($ScanScannersSetAside) === array('dead', 'mute') && count(preg_grep('/^WARNING!!! The mute scanner is not working & was set aside/', $TestLog)) === 1, (string)count($ScanNotes));
resetScanRecord(); $ScannerCalls = array(); $TestLog = array();
fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
$ScanScannerNames = array('alpha', 'dead'); $ScanIdentifier = $scanName;
$ScanNotes = 'not a list';
for ($i = 0; $i < 3; $i++) noteScannerHealth('dead', 'incomplete', TRUE);
check('notes that are no list are left as they are, & the scanner is set aside all the same', $ScanNotes === 'not a list' && array_keys($ScanScannersSetAside) === array('dead') && count($TestLog) === 1);
// A scan that was asked to stop asks a scanner nothing more, & believes no answer given while it was being stopped.
resetScanRecord(); $ScannerCalls = array(); $TestLog = array();
fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
$ScanScannerNames = array('dead'); $ScanIdentifier = $scanName;
$answers = array(noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'incomplete', TRUE));
$ScanSignalReceived = 15;
$answers[] = noteScannerHealth('dead', 'incomplete', TRUE);
check('a scan that was sent a signal to end hands no scanner the file, & sets none aside', $answers === array_fill(0, 3, array(TRUE, TRUE)) && $ScannerCalls === array() && $ScanScannersSetAside === array() && $ScanNotes === array() && $ScanStopReason === 'The scan was sent the signal TERM & stopped. What it had not read was not scanned.' && $TestLog === array('WARNING!!! The scan '.$scanName.' was sent the signal TERM & stopped before it had read everything.') && $ScanScannerHealth['dead'] === array('Unfinished' => 3, 'ProbeAfter' => 3), json_encode(array($answers, $TestLog, $ScanScannerHealth)));
resetScanRecord(); $ScannerCalls = array(); $TestLog = array();
fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
$ScanScannerNames = array('dead'); $ScanIdentifier = $scanName;
$ScannerHook = function ($path) { global $ScanSignalReceived; if (basename($path) === 'hrprotect-scanner-check.txt') $ScanSignalReceived = 2; };
$answers = array(noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'incomplete', TRUE), noteScannerHealth('dead', 'incomplete', TRUE));
$ScannerHook = NULL;
check('a scanner that could not judge the file while the scan was being sent a signal to end is not set aside for the signal', $answers === array_fill(0, 3, array(TRUE, TRUE)) && probeCalls() === array('dead') && $ScanScannersSetAside === array() && $ScanNotes === array() && $ScanStopReason === 'The scan was sent the signal INT & stopped. What it had not read was not scanned.' && $TestLog === array('WARNING!!! The scan '.$scanName.' was sent the signal INT & stopped before it had read everything.') && scandir($ScanStageDir) === array('.', '..'), json_encode(array($answers, $TestLog)));
resetScanRecord(); $ScannerCalls = array(); $TestLog = array();
$ScanStageDir = $ScanWorkLoc.'/Stage'; $ScanScannerNames = array('dead'); $ScanIdentifier = $scanName;
$TestLog = array();
$healthBefore = $ScanScannerHealth;
$answers = array(noteScannerHealth('', 'incomplete', TRUE), noteScannerHealth(array('alpha'), 'incomplete', TRUE), noteScannerHealth(NULL, 'clean', FALSE), noteScannerHealth(7, 'incomplete', TRUE));
check('a scanner with no name cannot be counted for. That is said, nothing is counted, & nothing is set aside', $answers === array_fill(0, 4, array(FALSE, TRUE)) && $TestLog === array_fill(0, 4, 'WARNING!!! The scan '.$scanName.' was asked to keep count of a scanner that has no name. Nothing was counted, & no scanner was set aside for it.') && $ScanScannerHealth === $healthBefore && $ScanScannersSetAside === array() && $ScannerCalls === array(), json_encode(array($answers, $TestLog)));
$ScanScannerHealth = 'not a list'; $ScanScannersSetAside = NULL; $TestLog = array();
check('a count that is not a list is begun again, & kept', noteScannerHealth('alpha', 'incomplete', TRUE) === array(TRUE, TRUE) && $ScanScannerHealth === array('alpha' => array('Unfinished' => 1, 'ProbeAfter' => 3)) && $ScanScannersSetAside === array() && $TestLog === array(), json_encode($ScanScannerHealth));
foreach (array(0, -4, 'three') as $noLimit) {
  $ScanBreakerLimit = $noLimit;
  resetScanRecord(); $ScanScannerNames = array('alpha');
  noteScannerHealth('alpha', 'clean', TRUE);
  check('a limit that is no number above nothing is a limit of one: '.json_encode($noLimit), $ScanScannerHealth === array('alpha' => array('Unfinished' => 0, 'ProbeAfter' => 1))); }
$ScanBreakerLimit = 3;

// 23c. A scan whose only scanner finishes nothing.
$completed = scan($base.'/breaker', array('dead'), $scanName);
check('it stops, with error 50006 once & error 50001 not at all', $completed === FALSE && count(preg_grep('/^ERROR!!! 50006, The dead scanner is not working & no other was running, so the scan '.$scanName.' was stopped! /', $TestLog)) === 1 && count(preg_grep('/ERROR!!!/', $TestLog)) === 1 && count(preg_grep('/WARNING!!! The dead scanner/', $TestLog)) === 0, json_encode(array_values(preg_grep('/ERROR|WARNING/', $TestLog))));
check('it says why, & calls nothing clean', $ScanStopReason === 'The dead scanner is not working & no other was running, so the scan stopped. Nothing it had not judged was called clean.' && $ScanTally['Clean'] === 0 && $ScanTally['Partial'] === 0 && $ScanTally['Read'] === 8 && $ScanTally['Incomplete'] === 8, json_encode($ScanTally));
check('the scanner was run eight times & no more, the file of this application\'s own among them', callsOf('dead') === 8 && count($ScannerCalls) === 8 && probeCalls() === array('dead') && $ScanTally['ScannerRuns'] === 8, json_encode($ScannerCalls));
check('the two files it left unfinished before it was asked are findings, & the scanner is named as set aside', findingsBy('incomplete') === array($base.'/breaker/f01.txt', $base.'/breaker/f02.txt') && $ScanScannersSetAside === array('dead' => $asideReason) && $ScanNotes === array('The dead scanner was set aside. '.$asideReason), json_encode(array(findingsBy('incomplete'), $ScanNotes)));
check('such a scan exits 3', scanExitStatus($ScanTally, $completed) === 3);
check('nothing is left staged, the file of this application\'s own included', count(glob($ScanStageDir.'/*')) === 0);
check('a scan that is named wrote down how far it was, through the stand-in', $StateSaves > 0);
$ScannerHook = function ($path) { global $ScanSignalReceived; if (basename($path) === 'hrprotect-scanner-check.txt') $ScanSignalReceived = 15; };
$completed = scan($base.'/breaker', array('dead'), $scanName);
$ScannerHook = NULL;
check('a scan sent a signal to end while its scanner was handed the file stops for the signal, & blames no scanner', $completed === FALSE && $ScanStopReason === 'The scan was sent the signal TERM & stopped. What it had not read was not scanned.' && $ScanScannersSetAside === array() && count(preg_grep('/ERROR!!!|is not working/', $TestLog)) === 0 && $ScanTally['Clean'] === 0 && $ScanTally['Partial'] === 0 && $ScanTally['Incomplete'] === 8 && $ScanTally['Read'] === 8 && probeCalls() === array('dead') && count(glob($ScanStageDir.'/*')) === 0, json_encode(array($ScanTally, array_values(preg_grep('/ERROR|WARNING/', $TestLog)))));

// 23d. Beside a scanner that works.
foreach (array('before it' => array('alpha', 'dead'), 'after it' => array('dead', 'alpha')) as $where => $scanners) {
  $completed = scan($base.'/breaker', $scanners, $scanName);
  check('with a working scanner asked '.$where.', the scan goes on to the end', $completed === TRUE && $ScanStopReason === '' && count(preg_grep('/ERROR!!!/', $TestLog)) === 0 && array_values(preg_grep('/WARNING!!!/', $TestLog)) === array('WARNING!!! The dead scanner is not working & was set aside by the scan '.$scanName.', which goes on without it. '.$asideReason), json_encode(array_values(preg_grep('/ERROR|WARNING/', $TestLog))));
  check('what was judged after that is counted as judged by fewer scanners, & nothing as clean ('.$where.')', $ScanTally['Read'] === 10 && $ScanTally['Clean'] === 0 && $ScanTally['Partial'] === 8 && $ScanTally['Incomplete'] === 2 && findingsBy('incomplete') === array($base.'/breaker/f01.txt', $base.'/breaker/f02.txt') && count($ScanFindings) === 2, json_encode($ScanTally));
  check('the scanner that was set aside was not run again, & the other was run once for each batch ('.$where.')', callsOf('dead') === 8 && callsOf('alpha') === 2 && probeCalls() === array('dead') && $ScanTally['ScannerRuns'] === 10 && count($ScannerCalls) === 10, json_encode($ScannerCalls));
  check('the findings say which scanner left each file unfinished ('.$where.')', field(field($ScanFindings, 0), 'Scanners') === array('dead' => 'incomplete') && field(field($ScanFindings, 1), 'Scanners') === array('dead' => 'incomplete'));
  check('such a scan exits 3 & not 0, & leaves nothing staged ('.$where.')', scanExitStatus($ScanTally, $completed) === 3 && count(glob($ScanStageDir.'/*')) === 0); }
put($base.'/breaker/f11.txt', 'EVIL after the scanner was set aside');
$completed = scan($base.'/breaker', array('alpha', 'dead'), $scanName);
check('a file the working scanner calls infected is still found after another was set aside, & the scan exits 1', $completed === TRUE && findingsBy('infected') === array($base.'/breaker/f11.txt') && $ScanTally['Infected'] === 1 && $ScanTally['Partial'] === 8 && $ScanTally['Incomplete'] === 2 && $ScanTally['Clean'] === 0 && $ScanTally['Read'] === 11 && scanExitStatus($ScanTally, $completed) === 1, json_encode($ScanTally));
vanish($base.'/breaker/f11.txt');
$completed = scan($base.'/breaker', array('alpha', 'beta'), $scanName);
check('the next scan trusts every scanner again, & a scan with none set aside calls clean files clean', $completed === TRUE && $ScanScannersSetAside === array() && $ScanTally['Clean'] === 10 && $ScanTally['Partial'] === 0 && $ScanTally['Incomplete'] === 0 && probeCalls() === array() && $ScanNotes === array() && scanExitStatus($ScanTally, $completed) === 0, json_encode($ScanTally));
$completed = scan($base.'/breaker', array('dead', 'mute'), $scanName);
check('two scanners that are not working are set aside one after the other, the first with a warning & the second with error 50006', $completed === FALSE && array_keys($ScanScannersSetAside) === array('dead', 'mute') && array_values(preg_grep('/ERROR!!!|WARNING!!!/', $TestLog)) === array('WARNING!!! The dead scanner is not working & was set aside by the scan '.$scanName.', which goes on without it. '.$asideReason, 'ERROR!!! 50006, The mute scanner is not working & no other was running, so the scan '.$scanName.' was stopped! '.$asideReason) && probeCalls() === array('dead', 'mute') && count($ScannerCalls) === 16 && $ScanTally['Clean'] === 0 && $ScanTally['Partial'] === 0 && $ScanTally['Incomplete'] === 8, json_encode(array($ScanTally, array_values(preg_grep('/ERROR|WARNING/', $TestLog)))));
fresh($base.'/fading', 0755, 'www-data');
for ($i = 1; $i <= 8; $i++) put($base.'/fading/a0'.$i.'.txt', 'clean '.$i);
for ($i = 1; $i <= 4; $i++) put($base.'/fading/h0'.$i.'.txt', 'HALF '.$i);
for ($i = 1; $i <= 4; $i++) put($base.'/fading/z0'.$i.'.txt', 'clean '.$i);
$completed = scan($base.'/fading', array('beta', 'fading'), $scanName);
check('what every scanner judged before one was set aside is still clean, & only what came after is judged by fewer', $completed === TRUE && array_keys($ScanScannersSetAside) === array('fading') && $ScanTally['Read'] === 16 && $ScanTally['Clean'] === 8 && $ScanTally['Partial'] === 6 && $ScanTally['Incomplete'] === 2 && findingsBy('incomplete') === array($base.'/fading/h01.txt', $base.'/fading/h02.txt') && callsOf('beta') === 2 && callsOf('fading') === 9 && scanExitStatus($ScanTally, $completed) === 3, json_encode(array($ScanTally, findingsBy('incomplete'), count($ScannerCalls))));

// 23e. Nothing that is scanned can set a scanner aside.
fresh($base.'/unfinished', 0755, 'www-data');
for ($i = 1; $i <= 10; $i++) put($base.'/unfinished/h'.sprintf('%02d', $i).'.txt', 'HALF '.$i);
$completed = scan($base.'/unfinished', array('alpha'), $scanName);
check('ten files a working scanner cannot finish are ten findings, & the scanner is asked twice & never set aside', $completed === TRUE && count(findingsBy('incomplete')) === 10 && $ScanTally['Incomplete'] === 10 && $ScanTally['Partial'] === 0 && $ScanScannersSetAside === array() && probeCalls() === array('alpha', 'alpha') && count($ScannerCalls) === 20 && $ScanTally['ScannerRuns'] === 20 && $ScanStopReason === '' && count(preg_grep('/ERROR!!!|WARNING!!! The alpha scanner/', $TestLog)) === 0 && $ScanScannerHealth['alpha'] === array('Unfinished' => 1, 'ProbeAfter' => 12), json_encode(array($ScanTally, probeCalls(), $ScanScannerHealth)));
check('such a scan exits 3, because of the files', scanExitStatus($ScanTally, $completed) === 3);
$completed = scan($base.'/unfinished', array('accuser'), $scanName);
check('a scanner that calls the file of this application\'s own infected is not set aside, & that file is no finding', $completed === TRUE && $ScanScannersSetAside === array() && probeCalls() === array('accuser', 'accuser') && $ScanTally['Infected'] === 0 && findingsBy('infected') === array() && $ScanTally['Quarantined'] === 0 && count(findingsBy('incomplete')) === 10 && count($ScanFindings) === 10, json_encode($ScanTally));
$completed = scan($base.'/unfinished', array('mute'), $scanName);
check('a scanner that says nothing of the file of this application\'s own is set aside, & that is error 50006 & not 50001', $completed === FALSE && count(preg_grep('/^ERROR!!! 50006, The mute scanner/', $TestLog)) === 1 && count(preg_grep('/50001/', $TestLog)) === 0 && array_keys($ScanScannersSetAside) === array('mute') && probeCalls() === array('mute'));

// 23f. The exit status of a scan, from what it counted.
$ScanIdentifier = $scanName; $TestLog = array();
$cleanTally = array('Read' => 10, 'Clean' => 10, 'Partial' => 0, 'Infected' => 0, 'Suspicious' => 0, 'Incomplete' => 0, 'Quarantined' => 0, 'Folders' => 1, 'Links' => 0, 'Special' => 0, 'Elsewhere' => 0, 'ScannerRuns' => 2);
check('a scan that read everything & found nothing exits 0', scanExitStatus($cleanTally, TRUE) === 0 && scanExitStatus(array_merge($cleanTally, array('Read' => 0, 'Clean' => 0)), TRUE) === 0);
foreach (array('Infected', 'Suspicious') as $found) check('one file '.strtolower($found).' is 1, whatever else is so', scanExitStatus(array_merge($cleanTally, array($found => 1)), TRUE) === 1 && scanExitStatus(array_merge($cleanTally, array($found => 1, 'Incomplete' => 5, 'Partial' => 5)), FALSE) === 1);
foreach (array('Incomplete' => 'not read in full', 'Partial' => 'judged by fewer scanners than were asked for') as $short => $why) check('one file '.$why.' is 3', scanExitStatus(array_merge($cleanTally, array($short => 1)), TRUE) === 3);
foreach (array('FALSE' => FALSE, 'nothing' => NULL, 'a number' => 1, 'a word' => 'TRUE') as $why => $notCompleted) check('a walk that did not reach its end is 3, & only TRUE says that it did: '.$why, scanExitStatus($cleanTally, $notCompleted) === 3);
check('none of those is a tally that cannot be read, so nothing was logged', $TestLog === array(), json_encode($TestLog));
$unreadable = 'WARNING!!! What the scan '.$scanName.' counted could not be read, so it ends with status 3 whatever it found.';
foreach (array('no tally' => NULL, 'an empty tally' => array(), 'a word' => 'clean') as $why => $notTally) {
  $TestLog = array();
  check('a tally that cannot be read is 3, & a warning says so: '.$why, scanExitStatus($notTally, TRUE) === 3 && $TestLog === array($unreadable), json_encode($TestLog)); }
foreach (array('Infected', 'Suspicious', 'Incomplete', 'Partial') as $key) {
  $without = $cleanTally; unset($without[$key]);
  $TestLog = array();
  check('a tally without '.$key.', or with it as a word, below nothing or nothing at all, is 3 with the warning each time', scanExitStatus($without, TRUE) === 3 && scanExitStatus(array_merge($cleanTally, array($key => '0')), TRUE) === 3 && scanExitStatus(array_merge($cleanTally, array($key => -1)), TRUE) === 3 && scanExitStatus(array_merge($cleanTally, array($key => NULL)), TRUE) === 3 && $TestLog === array_fill(0, 4, $unreadable), json_encode($TestLog)); }
$TestLog = array();
check('a tally with something found & something that cannot be read is 3 & not 1, because it cannot be read', scanExitStatus(array_merge($cleanTally, array('Infected' => 1, 'Partial' => 'many')), TRUE) === 3 && $TestLog === array($unreadable));
$InfectedFileAction = $actionBefore;
chdir($start);
// 24. The command of coverage is handed over as the others are, & --probe is a flag. Every check from here on was added for v0.0.5.
$_SERVER['argv'] = array('protectCore.php', '--app-coverage');
list ($status, $printed) = command('--app-coverage');
check('--app-coverage is handed nothing & no --probe, & what it returns is the status', $status === 3 && $CommandCalls === array(array('coverage', '', FALSE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage', '--probe');
list ($status, $printed) = command('--app-coverage', '--probe', '');
check('--probe is read from the command line, & is never a value', $status === 3 && $CommandCalls === array(array('coverage', '', TRUE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage', '--PROBE', '-y');
list ($status, $printed) = command('--app-coverage', '--PROBE', '-y');
check('it is read in any case, with another flag after it', $CommandCalls === array(array('coverage', '', TRUE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage', '-y', '--probe');
list ($status, $printed) = command('--app-coverage', '-y', '--probe');
check('& with another flag before it', $CommandCalls === array(array('coverage', '', TRUE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage', 'probe');
list ($status, $printed) = command('--app-coverage', 'probe', '');
check('a value typed after the command is handed to it, which is where it is refused', $CommandCalls === array(array('coverage', 'probe', FALSE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage', '--probe.php');
list ($status, $printed) = command('--app-coverage', '--probe.php', '');
check('--probe.php is not --probe', $CommandCalls === array(array('coverage', '--probe.php', FALSE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage', '--probe', 'all');
list ($status, $printed) = command('--app-coverage', '--probe', 'all');
check('a value typed after --probe refuses the command', $status === 2 && $CommandCalls === array() && strpos($printed, '-y, --detach & --probe are typed last') !== FALSE && count(preg_grep('/WARNING!!! The command --app-coverage was refused, because something was typed after a flag/', $TestLog)) === 1, 'status '.$status.', '.count($CommandCalls).' call(s)');
$_SERVER['argv'] = array('protectCore.php', '--app-scan', $home, '--probe');
list ($status, $printed) = command('--app-scan', $home, '--probe');
check('--probe means nothing to a scan, & is not taken for a scanner', $status === 0 && $CommandCalls === array(array('scan', $home, '')), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage', '--detach');
list ($status, $printed) = command('--app-coverage', '--detach', '');
check('& --detach means nothing to --app-coverage', $CommandCalls === array(array('coverage', '', FALSE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-nothing', $home);
list ($status, $printed) = command('--app-nothing', $home, '');
check('the command is named among those an operator may type', strpos($printed, ', --app-coverage, ') !== FALSE);
// 24b. The command of the scan on a schedule is handed over as the others are. Every check of this section was added for v0.0.7.
check('so is the command of the scan on a schedule, where it stands among the commands of a scan', strpos($printed, 'It has --app-scan, --app-scan-status, --app-scan-stop, --app-scan-scheduled, --app-quarantine, ') !== FALSE, $printed);
$_SERVER['argv'] = array('protectCore.php', '--app-scan-scheduled');
list ($status, $printed) = command('--app-scan-scheduled');
check('--app-scan-scheduled is handed nothing, & what it returns is the status', $status === 1 && $CommandCalls === array(array('scheduled', '')), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--APP-SCAN-SCHEDULED');
list ($status, $printed) = command('--app-scan-scheduled');
check('no other command is run for it, & it is run for no other', $CommandCalls === array(array('scheduled', '')) && command('--app-scan-stop', '', '')[0] === 1 && $CommandCalls === array(array('stop', '')) && command('--app-quarantine', '', '')[0] === 0 && $CommandCalls === array(array('quarantine', '')), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-scan-scheduled', $home);
list ($status, $printed) = command('--app-scan-scheduled', $home, '');
check('a value typed after it is handed to it, which is where it is refused', $CommandCalls === array(array('scheduled', $home)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-scan-scheduled', '--detach');
list ($status, $printed) = command('--app-scan-scheduled', '--detach', '');
check('--detach means nothing to it, & is not taken for a value', $status === 1 && $CommandCalls === array(array('scheduled', '')), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-scan-scheduled', '--probe', $home);
list ($status, $printed) = command('--app-scan-scheduled', '--probe', $home);
check('a value typed after a flag refuses it, as it refuses every command', $status === 2 && $CommandCalls === array() && count(preg_grep('/WARNING!!! The command --app-scan-scheduled was refused, because something was typed after a flag/', $TestLog)) === 1, 'status '.$status.', '.count($CommandCalls).' call(s)');
$_SERVER['argv'] = $argv;
$RunningAsRoot = FALSE;
list ($status, $printed) = command('--app-scan-scheduled');
check('it is not run for anybody but root', $status === 1 && $CommandCalls === array(array('refused', '--app-scan-scheduled')), json_encode($CommandCalls));
$RunningAsRoot = TRUE; $EngineActive = FALSE;
list ($status, $printed) = command('--app-scan-scheduled');
check('nor without the Engine', $status === 1 && $CommandCalls === array() && strpos($printed, 'needs the Engine') !== FALSE);
$EngineActive = TRUE;
// 24c. The command of the check of coverage on a schedule is handed over as the others are. Every check of this section was added for v0.0.8.
$_SERVER['argv'] = array('protectCore.php', '--app-nothing', $home);
list ($status, $printed) = command('--app-nothing', $home, '');
check('the command of the check on a schedule is the last of those an operator may type', strpos($printed, 'HRProtect has no --app-nothing command. It has --app-scan, --app-scan-status, --app-scan-stop, --app-scan-scheduled, --app-quarantine, --app-restore, --app-purge, --app-events, --app-event, --app-coverage, --app-coverage-scheduled.'.PHP_EOL) !== FALSE, $printed);
$_SERVER['argv'] = array('protectCore.php', '--app-coverage-scheduled');
list ($status, $printed) = command('--app-coverage-scheduled');
check('--app-coverage-scheduled is handed nothing & no --probe, & what it returns is the status', $status === 1 && $CommandCalls === array(array('check', '', FALSE)), json_encode($CommandCalls));
check('no other command is run for it, & it is run for no other', command('--app-coverage', '', '')[0] === 3 && $CommandCalls === array(array('coverage', '', FALSE)) && command('--app-scan-scheduled', '', '')[0] === 1 && $CommandCalls === array(array('scheduled', '')) && command('--app-coverage-scheduled', '', '')[0] === 1 && $CommandCalls === array(array('check', '', FALSE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage-scheduled', 'probe');
list ($status, $printed) = command('--app-coverage-scheduled', 'probe', '');
check('a value typed after it is handed to it, which is where it is refused', $CommandCalls === array(array('check', 'probe', FALSE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage-scheduled', '--probe');
list ($status, $printed) = command('--app-coverage-scheduled', '--probe', '');
check('--probe is handed to it as a flag & not as a value, which is where that is refused as well', $CommandCalls === array(array('check', '', TRUE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage-scheduled', '--detach', '-y');
list ($status, $printed) = command('--app-coverage-scheduled', '--detach', '-y');
check('--detach & -y mean nothing to it, & neither is taken for a value or for --probe', $status === 1 && $CommandCalls === array(array('check', '', FALSE)), json_encode($CommandCalls));
$_SERVER['argv'] = array('protectCore.php', '--app-coverage-scheduled', '--probe', 'all');
list ($status, $printed) = command('--app-coverage-scheduled', '--probe', 'all');
check('a value typed after a flag refuses it, as it refuses every command', $status === 2 && $CommandCalls === array() && count(preg_grep('/WARNING!!! The command --app-coverage-scheduled was refused, because something was typed after a flag/', $TestLog)) === 1, 'status '.$status.', '.count($CommandCalls).' call(s)');
foreach (array('--app-coverage-schedule', '--app-coverage-scheduled-', '--app-coverage_scheduled', '--app-coveragescheduled') as $almost) {
  $_SERVER['argv'] = array('protectCore.php', $almost);
  list ($status, $printed) = command($almost);
  check($almost.' is not the command, & nothing is run for it', $status === 2 && $CommandCalls === array(), 'status '.$status.', '.json_encode($CommandCalls)); }
$_SERVER['argv'] = $argv;
$RunningAsRoot = FALSE;
list ($status, $printed) = command('--app-coverage-scheduled');
check('it is not run for anybody but root', $status === 1 && $CommandCalls === array(array('refused', '--app-coverage-scheduled')), json_encode($CommandCalls));
$RunningAsRoot = TRUE; $EngineActive = FALSE;
list ($status, $printed) = command('--app-coverage-scheduled');
check('nor without the Engine', $status === 1 && $CommandCalls === array() && strpos($printed, 'The --app-coverage-scheduled command needs the Engine') !== FALSE);
$EngineActive = TRUE;
$_SERVER['argv'] = array('protectCore.php', '--app-nothing', $home);
$_SERVER['argv'] = $argv;
$RunningAsRoot = FALSE;
list ($status, $printed) = command('--app-coverage');
check('it is not run for anybody but root', $status === 1 && $CommandCalls === array(array('refused', '--app-coverage')), json_encode($CommandCalls));
$RunningAsRoot = TRUE; $EngineActive = FALSE;
list ($status, $printed) = command('--app-coverage');
check('nor without the Engine', $status === 1 && $CommandCalls === array() && strpos($printed, 'needs the Engine') !== FALSE);
$EngineActive = TRUE;


// 25. After v0.0.6. Documentation/Build/Tests/hrprotect-mutate.py changed every line of protectCore.php by rule, & each check from here on is one that found missing.
// None of it is new behaviour. Each holds something the code already did & no check had held.
// Where a check needs a call of PHP's own to answer something it does not, the function is lifted a second time, into a namespace, & the call is stood in for.
function answer($value) { return array('answer', $value); }
function cut($text) { return substr($text, 0, 1000).'...'; }
// Waits for the first half of a second, so that two readings of the clock a moment apart are of the same second.
function earlyInTheSecond() { while (microtime(TRUE) - floor(microtime(TRUE)) > 0.5) usleep(20000); }

// 25a. Names, the record of a scan, & a path that could not be read.
check('a staged name of 130 bytes is its first 60 & its last 60', stagedNameFor(str_repeat('A', 10).str_repeat('b', 110).str_repeat('C', 10)) === str_repeat('A', 10).str_repeat('b', 100).str_repeat('C', 10));
check('one of 121 bytes loses the byte in its middle, & one of 120 is whole', stagedNameFor(str_repeat('x', 60).'M'.str_repeat('y', 60)) === str_repeat('x', 60).str_repeat('y', 60) && stagedNameFor(str_repeat('x', 60).str_repeat('y', 60)) === str_repeat('x', 60).str_repeat('y', 60));
$ScanTally = array('Read' => 9); $ScanFindings = array('left over'); $ScanStopReason = 'left over';
check('a record that is begun again says so, & holds nothing of the scan before', resetScanRecord() === TRUE && $ScanTally['Read'] === 0 && $ScanFindings === array() && $ScanStopReason === '');
$ScanWasToldToStop = TRUE; resetScanRecord();
check('nor that the scan before was told to stop, from v0.0.7', $ScanWasToldToStop === FALSE);
$keptLimit = $MaxScanFindings;
$MaxScanFindings = 3; resetScanRecord();
$wasRecorded = recordUnreadPath('/x/one', 'Why one was not read.');
check('a path that could not be read is one finding, counted once, & the scan goes on', $wasRecorded === TRUE && $ScanTally['Incomplete'] === 1 && $ScanFindings === array(array('Path' => '/x/one', 'Verdict' => 'incomplete', 'Scanners' => array(), 'Lines' => array('Why one was not read.'), 'Outcome' => 'reported', 'QuarantineId' => '', 'Notice' => '')) && $ScanStopReason === '', json_encode(array($wasRecorded, $ScanTally['Incomplete'], $ScanStopReason)));
recordUnreadPath('/x/two', 'Why.');
$reasonAtTwo = $ScanStopReason;
recordUnreadPath('/x/three', 'Why.');
check('the scan stops at the limit of findings & not before it, & says so', $reasonAtTwo === '' && $ScanStopReason === 'The scan stopped after 3 findings, which is --Maximum Scan Findings--. What it had not reached was not scanned.' && $ScanTally['Incomplete'] === 3, $reasonAtTwo.'|'.$ScanStopReason);
$MaxScanFindings = 0; resetScanRecord();
recordUnreadPath('/x/one', 'Why.');
check('a limit of none is a limit of one', $ScanStopReason === 'The scan stopped after 1 findings, which is --Maximum Scan Findings--. What it had not reached was not scanned.', $ScanStopReason);
$MaxScanFindings = 1; resetScanRecord(); $ScanStopReason = 'It was asked to stop.';
recordUnreadPath('/x/one', 'Why.');
check('a scan that has a reason to stop keeps the reason it has', $ScanStopReason === 'It was asked to stop.', $ScanStopReason);
check('a scan that stopped itself at the limit of findings was not told to stop, so a run of several scans goes on', $ScanWasToldToStop === FALSE);
$MaxScanFindings = $keptLimit; resetScanRecord();

// 25b. How far a scan is, & a request to stop. What a scan writes down is a stand-in here that counts.
$ScanIdentifier = '20261116-101010-aaaaaaaaaaaa'; $ScanStateFailed = FALSE;
earlyInTheSecond();
$savesBefore = $StateSaves; $ScanStateSavedAt = time() - 4;
$notedEarly = noteScanProgress(); $savesEarly = $StateSaves - $savesBefore;
$ScanStateSavedAt = time() - 5;
$notedDue = noteScanProgress(); $savesDue = $StateSaves - $savesBefore;
check('how far a scan is, is written down five seconds after it last was & not before', $notedEarly === FALSE && $savesEarly === 0 && $notedDue === TRUE && $savesDue === 1, json_encode(array($notedEarly, $savesEarly, $notedDue, $savesDue)));
$ScanIdentifier = ''; $ScanStateSavedAt = 0;
check('a scan with no name writes nothing down', noteScanProgress() === FALSE && $StateSaves - $savesBefore === 1);
resetScanRecord(); $ScanSignalReceived = 0; $TestLog = array();
vanish($ScanStopFile); put($ScanStopFile, '', 'root', 0600);
check('a scan with no name is not stopped by a stop file that names none', scanShouldStop() === FALSE && $ScanStopReason === '' && $TestLog === array(), $ScanStopReason.json_encode($TestLog));
check('& a scan that was not told to stop does not say it was', $ScanWasToldToStop === FALSE);
$ScanIdentifier = '20261116-101010-aaaaaaaaaaaa';
vanish($ScanStopFile); put($ScanStopFile, $ScanIdentifier.str_repeat(' ', 64 - strlen($ScanIdentifier)).'x', 'root', 0600);
check('a stop file is read to its first 64 bytes', scanShouldStop() === TRUE && $ScanStopReason === 'The scan was stopped by an administrator. What it had not read was not scanned.', $ScanStopReason.json_encode($TestLog));
check('a scan that obeyed --app-scan-stop says it was told to stop, from v0.0.7, which ends a run of several scans', $ScanWasToldToStop === TRUE);
vanish($ScanStopFile); resetScanRecord(); $TestLog = array();
$ScanIdentifier = '20261116-101010-aaaaaaaaaaaa'; $ScanSignalReceived = 15;
check('so does one that obeyed a signal to end', $ScanWasToldToStop === FALSE && scanShouldStop() === TRUE && $ScanWasToldToStop === TRUE && $ScanStopReason === 'The scan was sent the signal TERM & stopped. What it had not read was not scanned.', $ScanStopReason);
resetScanRecord(); $TestLog = array();

// 25c. Scanners.
$keptPipelines = $Pipelines;
list ($resolved, $names, $notice) = resolveScanners('al/pha');
check('a scanner named with a slash in it is the scanner without it', $resolved && $names === array('alpha') && $notice === '', $notice);
list ($resolved, $names, $notice) = resolveScanners(str_repeat('z', 1200));
check('a scanner there is none of is named cut at 1000 bytes', !$resolved && $notice === 'There is no scanner called '.cut(str_repeat('z', 1200)).'. Run  --pipeline --list  to see the scanners this installation has.', $notice);
$Pipelines = 'no list';
list ($resolved, $names, $notice) = resolveScanners('all');
check('a list of pipelines that is no list is a Pipeline Core that is not loaded', $resolved === FALSE && $names === array() && $notice === 'The Pipeline Core is not loaded, so no scanner can be run.', $notice);
$scanner = function ($family) { return array('Kind' => 'scanner', 'Family' => $family); };
$Pipelines = array('One' => $scanner('Alpha'), 'Two' => $scanner('ALPHA'), 'Nameless' => $scanner(''), 'Ten' => $scanner('10'), 'TenAgain' => $scanner('1e1'), 'Away' => $scanner('Absent'), 'Other' => array('Kind' => 'file', 'Family' => 'Quarantine'));
$TestLog = array();
list ($resolved, $names, $notice) = resolveScanners('all');
check('every scanner is each family once, none with no name, & two names that are one number are two', $resolved && $names === array('alpha', '10', '1e1') && $notice === '', json_encode($names).$notice);
check('a scanner that every scanner runs without is said as a warning', $TestLog === array('WARNING!!! The absent scanner is not installed on this server, so a scan with every scanner runs without it.'), json_encode($TestLog));
$Pipelines = array('One' => $scanner('Alpha'), 'Away' => $scanner('Absent'));
list ($resolved, $names, $notice) = resolveScanners('all');
check('one scanner that is installed is every scanner, & nothing is said against it', $resolved && $names === array('alpha') && $notice === '', json_encode($names).$notice);
$Pipelines = array('Away' => $scanner('Absent'));
list ($resolved, $names, $notice) = resolveScanners('all');
check('every scanner where none can be run is no scan, & it says what to run', !$resolved && $names === array() && $notice === 'No scanner can be run on this server. Run  --setup --check-depends  to see what each needs.', $notice);
// From v0.0.9. A scanner that is installed & that the Engine does not offer for want of an approval is said to be so, with the record & what it does not approve.
// Until then a scan called it not installed, which it is not.
$why = '--Require Current Dependency Approvals-- is TRUE in config.php & Resources/Pipelines/';
$Pipelines = array('One' => $scanner('Alpha'), 'Two' => $scanner('Beta')); $Approvals = array('Two' => array(array('Bubblewrap' => array(), 'Beta' => array()), TRUE)); $TestLog = array();
list ($resolved, $names, $notice) = resolveScanners('beta');
check('a scanner named alone that the Engine does not offer refuses the scan, & the scan says it is not offered & why', $resolved === FALSE && $names === array() && $notice === 'The beta scanner is not offered on this server, because '.$why.'Two/DEPENDENCY_APPROVALS.txt holds no current approval of Bubblewrap & Beta. Run  --setup --check-depends  to see what it needs.' && $TestLog === array(), $notice.json_encode($TestLog));
list ($resolved, $names, $notice) = resolveScanners('all');
check('every scanner runs without it, & the warning says why', $resolved && $names === array('alpha') && $notice === '' && $TestLog === array('WARNING!!! The beta scanner is not offered on this server, because '.$why.'Two/DEPENDENCY_APPROVALS.txt holds no current approval of Bubblewrap & Beta, so a scan with every scanner runs without it.'), json_encode(array($names, $notice, $TestLog)));
$Approvals = array('Two' => array(array(), FALSE)); $TestLog = array();
list ($resolved, $names, $notice) = resolveScanners('beta');
check('a record that cannot be read is said to be so', $resolved === FALSE && $notice === 'The beta scanner is not offered on this server, because '.$why.'Two/DEPENDENCY_APPROVALS.txt cannot be read. Run  --setup --check-depends  to see what it needs.', $notice);
$Pipelines = array('One' => $scanner('Alpha'), 'Away' => $scanner('Absent'), 'Two' => $scanner('Beta')); $Approvals = array('One' => array(array('Alpha' => array()), TRUE), 'Two' => array(array('Beta' => array()), TRUE)); $TestLog = array();
list ($resolved, $names, $notice) = resolveScanners('all');
check('every scanner where none can be run is no scan, & the log says of each why it cannot', !$resolved && $names === array() && $notice === 'No scanner can be run on this server. Run  --setup --check-depends  to see what each needs.' && $TestLog === array(
  'WARNING!!! The alpha scanner is not offered on this server, because '.$why.'One/DEPENDENCY_APPROVALS.txt holds no current approval of Alpha, so a scan with every scanner runs without it.',
  'WARNING!!! The absent scanner is not installed on this server, so a scan with every scanner runs without it.',
  'WARNING!!! The beta scanner is not offered on this server, because '.$why.'Two/DEPENDENCY_APPROVALS.txt holds no current approval of Beta, so a scan with every scanner runs without it.'), json_encode(array($notice, $TestLog)));
list ($resolved, $names, $notice) = resolveScanners('absent');
check('a scanner without its tools is still called not installed, whatever its approvals', $resolved === FALSE && $notice === 'The absent scanner is not installed on this server. Run  --setup --check-depends  to see what it needs.', $notice);
$Approvals = array();
$Pipelines = $keptPipelines; $TestLog = array();

// 25d. What can be scanned, & a private folder.
fresh($home.'/typed'); put($home.'/typed/file.txt', 'typed');
chdir($home);
list ($usable, $path, $notice) = resolveScanTarget('typed/file.txt');
chdir($start);
check('a path typed from the working folder is resolved from it', $usable && $path === $home.'/typed/file.txt' && $notice === '', $notice);
$longMissing = $home.longPathOf(1100);
list ($usable, $path, $notice) = resolveScanTarget($longMissing);
check('a path that is not there is named cut at 1000 bytes', !$usable && $path === '' && $notice === cut($longMissing).' does not exist, or cannot be reached.', $notice);
check('& so it is where the path was resolved already', examineScanTarget($longMissing) === array(FALSE, cut($longMissing).' does not exist, or cannot be reached.'));
$deep = $home.'/'.implode('/', array_fill(0, 6, str_repeat('d', 200)));
fresh($deep);
symlink($home, $deep.'/link');
check('a link at the end of a long path is named cut at 1000 bytes', strlen($deep) > 1000 && examineScanTarget($deep.'/link') === array(FALSE, cut($deep.'/link').' is neither a file nor a folder.'), json_encode(examineScanTarget($deep.'/link')));
$keptKinds = $KernelFilesystems;
$deepStatus = lstat($deep);
$scratchKind = filesystemKindOf($deepStatus['dev']);
$KernelFilesystems[] = $scratchKind;
check('& so is a path on a filesystem the kernel fills', $scratchKind !== '' && examineScanTarget($deep) === array(FALSE, cut($deep).' is on a '.$scratchKind.' filesystem, which the kernel fills rather than a disk, so it is never scanned.'), json_encode(examineScanTarget($deep)));
$KernelFilesystems = $keptKinds;
put($base.'/NotAFolder', 'A file where a folder should be.', 'root', 0600);
check('a file that is root\'s alone where a folder should be is no private folder', claimPrivateFolder($base.'/NotAFolder') === array(FALSE, $base.'/NotAFolder is not a folder & could not be made.'), json_encode(claimPrivateFolder($base.'/NotAFolder')));

// 25e. The kind of a filesystem, from lines a check hands it in place of /proc/self/mountinfo.
standInFor('hooked', array('file'));
liftFunctionsInto('hooked', $tree.'/protectCore.php', array('filesystemKindOf'), array());
function mountsOf($lines) { setHooks(array('file' => function ($arguments, $count) use ($lines) { return ($arguments[0] === '/proc/self/mountinfo') ? answer($lines) : NULL; })); }
$firstDisk = (8 << 8) | 1;
$manyDisks = (300 & 0xff) | (8 << 8) | ((300 & ~0xff) << 12);
mountsOf(array('36 35 8:1 / /mnt rw,noatime shared:1 - ext4 /dev/sda1 rw'));
check('the kind of a filesystem is the word after the dash, & not the one after that', \hooked\filesystemKindOf($firstDisk) === 'ext4', \hooked\filesystemKindOf($firstDisk));
mountsOf(array('36 35 8:300 / /mnt rw,noatime shared:1 - xfs /dev/sdt12 rw'));
check('a device whose minor number is over 255 is found', \hooked\filesystemKindOf($manyDisks) === 'xfs', \hooked\filesystemKindOf($manyDisks));
mountsOf(array('36 35 8:1 / /mnt rw,noatime shared:1 -', '37 35 8:1 / /mnt2 rw,noatime shared:1 - ext4'));
check('a line that ends at its dash is passed over, & one with a kind & nothing after it is read', \hooked\filesystemKindOf($firstDisk) === 'ext4', \hooked\filesystemKindOf($firstDisk));
mountsOf(array('36 35 8:1 - bogus /dev/sda1 rw', '37 35 8:1 / /mnt rw,noatime shared:1 - ext4 /dev/sda1 rw'));
check('a line whose dash comes too early to be the one before the kind is passed over', \hooked\filesystemKindOf($firstDisk) === 'ext4', \hooked\filesystemKindOf($firstDisk));
setHooks(array());

// 25f. Staging one file. For the room that is left the function is lifted into the namespace, where a check says how much there is.
resetScanRecord(); fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
fresh($home.'/staged');
put($home.'/staged/runs.sh', 'run by any', 'www-data', 0755);
put($home.'/staged/one-byte', 'x');
put($home.'/staged/roomy.txt', 'twelve bytes');
chdir($home.'/staged'); clearstatcache(TRUE);
$status = lstat('runs.sh');
list ($staged, $notice) = stageFileForScan('runs.sh', $status, $home.'/staged/runs.sh');
check('a file any account may run is read', $staged && $notice === '' && file_get_contents($ScanBatch[0]['Staged']) === 'run by any', $notice);
$status = lstat('one-byte');
list ($staged, $notice) = stageFileForScan('one-byte', $status, $home.'/staged/one-byte');
check('a file of one byte is read', $staged && file_get_contents($ScanBatch[1]['Staged']) === 'x', $notice);
$status = lstat('roomy.txt');
list ($staged, $notice) = stageFileForScan('gone.txt', $status, $home.'/staged/gone.txt');
check('a name that is gone by the time it is opened is not staged, & says so', $staged === FALSE && $notice === 'It could not be opened, or it changed as it was opened.' && count($ScanBatch) === 2, $notice);
$wrong = $status; $wrong['dev'] = $status['dev'] + 1;
list ($staged, $notice) = stageFileForScan('roomy.txt', $wrong, $home.'/staged/roomy.txt');
check('a file with the same number on another device is not the file that was examined', $staged === FALSE && $notice === 'It could not be opened, or it changed as it was opened.' && count($ScanBatch) === 2, $notice);
standInFor('hooked', array('disk_free_space', 'rename'));
liftFunctionsInto('hooked', $tree.'/protectCore.php', array('stageFileForScan', 'judgeStagedSet'), array('rename', 'rmdir', 'unlink'));
$room = array();
foreach (array('unknown' => FALSE, 'exactly enough' => (float)(12 + 67108864), 'one byte short' => (float)(12 + 67108863)) as $why => $free) {
  setHooks(array('disk_free_space' => function ($arguments, $count) use ($free) { return answer($free); }));
  $room[$why] = \hooked\stageFileForScan('roomy.txt', $status, $home.'/staged/roomy.txt'); }
setHooks(array());
check('a file is staged where the room that is left is not known, & where it is the size of the file & 64 MiB', $room['unknown'] === array(TRUE, '') && $room['exactly enough'] === array(TRUE, ''), json_encode($room));
check('& is not where it is one byte less', $room['one byte short'] === array(FALSE, 'The scan folder has no room to read it into.'), json_encode($room['one byte short']));
chdir($start);

// 25g. What a scan says of a file it found.
$keptSuspicious = $SuspiciousFileAction; $SuspiciousFileAction = 'report';
resetScanRecord(); $TestLog = array();
$longFound = '/srv/www/'.str_repeat('f', 1200);
$foundFile = array('Path' => $longFound, 'Folder' => $base.'/nowhere', 'Staged' => $base.'/nowhere/f', 'Identity' => array('Device' => 1, 'Inode' => 2, 'Size' => 3, 'Modified' => 4));
ob_start(); $wasRecorded = recordScanFinding($foundFile, 'suspicious', array('alpha' => 'suspicious'), array('alpha: Suspicious: f')); $foundSaid = (string)ob_get_clean();
check('a finding is printed as it is made, with its path cut at 1000 bytes', $wasRecorded === TRUE && $foundSaid === '  Suspicious  '.cut($longFound).PHP_EOL, $foundSaid);
check('& so is the path in the warning', $TestLog === array('WARNING!!! A scan found '.cut($longFound).' suspicious & left it where it is, as config.php says.'), json_encode($TestLog));
resetScanRecord(); $TestLog = array(); $SuspiciousFileAction = 'delete';
ob_start(); recordScanFinding(array('Path' => '/srv/www/odd.bin') + $foundFile, 'suspicious', array('alpha' => 'suspicious'), array()); ob_end_clean();
check('a setting that names no action is said as a warning, before the finding is', $TestLog === array('WARNING!!! The action configured for a file that is suspicious is neither quarantine nor report, so the file was reported & left where it is. Correct it in config.php.', 'WARNING!!! A scan found /srv/www/odd.bin suspicious & left it where it is, as config.php says.'), json_encode($TestLog));
$SuspiciousFileAction = 'report'; $MaxScanFindings = 1; resetScanRecord();
ob_start(); recordScanFinding(array('Path' => '/srv/www/odd.bin') + $foundFile, 'suspicious', array('alpha' => 'suspicious'), array()); ob_end_clean();
check('a limit of one finding stops the scan at the first', $ScanStopReason === 'The scan stopped after 1 findings, which is --Maximum Scan Findings--. What it had not reached was not scanned.', $ScanStopReason);
$MaxScanFindings = $keptLimit; resetScanRecord(); $TestLog = array();

// 25h. A set that is judged.
fresh($home.'/ranked'); put($home.'/ranked/half-odd.txt', 'HALF ODD');
scan($home.'/ranked', array('fading', 'alpha'));
check('a file one scanner left unfinished & the next calls suspicious is suspicious', findingsBy('suspicious') === array($home.'/ranked/half-odd.txt') && findingsBy('incomplete') === array(), json_encode($ScanFindings));
vanish($home.'/ranked/half-odd.txt'); put($home.'/ranked/odd-beta.txt', 'ODD BETA');
$keptInfected = $InfectedFileAction; $InfectedFileAction = 'report';
scan($home.'/ranked', array('alpha', 'beta'));
check('& one the first calls suspicious & the next infected is infected', findingsBy('infected') === array($home.'/ranked/odd-beta.txt') && findingsBy('suspicious') === array(), json_encode($ScanFindings));
$InfectedFileAction = $keptInfected;
fresh($home.'/pair'); put($home.'/pair/a.txt', 'a'); put($home.'/pair/b.txt', 'b');
$seenSets = array();
$ScannerHook = function ($path) use (&$seenSets) { clearstatcache(TRUE); $seenSets[] = array($path, fileperms($path) & 07777, fileperms(dirname($path)) & 07777); };
$keptMask = umask(0022);
scan($home.'/pair', array('alpha'));
umask($keptMask);
$ScannerHook = NULL;
check('a set is handed over in a folder named by the number after the last file staged, which no other account can enter', $seenSets === array(array($ScanStageDir.'/set-000000003/files', 0700, 0700)), json_encode($seenSets));
resetScanRecord(); fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage'; $ScannerCalls = array(); $TestLog = array();
$ScanScannerNames = array('alpha');
chdir($home.'/pair'); clearstatcache(TRUE);
foreach (array('a.txt', 'b.txt') as $pairName) stageFileForScan($pairName, lstat($pairName), $home.'/pair/'.$pairName);
chdir($start);
$stagedPair = $ScanBatch;
setHooks(array('rename' => function ($arguments, $count) { return ($count === 1) ? answer(FALSE) : NULL; }));
$setWasJudged = \hooked\judgeStagedSet($stagedPair, array('alpha'));
setHooks(array());
check('a file that could not be moved to where a scanner looks is recorded as unread, & the rest of its set is judged without it', $setWasJudged === TRUE && count($stagedPair) === 2 && $ScanFindings === array(array('Path' => $home.'/pair/a.txt', 'Verdict' => 'incomplete', 'Scanners' => array(), 'Lines' => array('It could not be handed to a scanner.'), 'Outcome' => 'reported', 'QuarantineId' => '', 'Notice' => '')) && $ScanTally['Clean'] === 1 && count($ScannerCalls) === 1 && $ScannerCalls[0][2] === 1, json_encode(array($ScanFindings, $ScanTally, $ScannerCalls)));
fresh($home.'/wordy'); put($home.'/wordy/one.txt', 'one');
scan($home.'/wordy', array('wordy'));
check('a line a scanner says of a file is kept cut at 1000 bytes', count($ScanFindings) === 1 && $ScanFindings[0]['Lines'] === array('wordy: '.cut(str_repeat('w', 1200))), json_encode($ScanFindings));
resetScanRecord(); $ScanBatchLoad = 55;
check('a batch with nothing in it is judged, & what the next may hold is counted from none', judgeScanBatch(array('alpha')) === TRUE && $ScanBatchLoad === 0);
chdir($start);
$SuspiciousFileAction = $keptSuspicious; $TestLog = array();

// 25i. The walk.
$unreadAs = function ($path, $why) { return array('Path' => $path, 'Verdict' => 'incomplete', 'Scanners' => array(), 'Lines' => array($why), 'Outcome' => 'reported', 'QuarantineId' => '', 'Notice' => ''); };
$beyond = $deep.'/link/typed';
scan($beyond, array('alpha'));
check('a folder beyond a link is not entered, & what is said of it is cut at 1000 bytes', $ScanTally['Read'] === 0 && $ScanFindings === array($unreadAs($beyond, 'The folder could not be entered. '.cut($deep.'/link is a link.'))), json_encode($ScanFindings));
fresh($home.'/alone'); put($home.'/alone/plain.txt', 'plain'); put($home.'/alone/runs.sh', 'runs', 'www-data', 0755); put($home.'/alone/other.txt', 'EVIL beside it'); symlink($home.'/alone/plain.txt', $home.'/alone/a-link');
scan($home.'/alone/plain.txt', array('alpha'));
check('one file named alone is read & leaves no finding, & nothing beside it is read', $ScanTally['Read'] === 1 && $ScanTally['Clean'] === 1 && $ScanFindings === array(), json_encode(array($ScanTally, $ScanFindings)));
scan($home.'/alone/runs.sh', array('alpha'));
check('so is one that any account may run', $ScanTally['Read'] === 1 && $ScanTally['Clean'] === 1 && $ScanFindings === array(), json_encode(array($ScanTally, $ScanFindings)));
scan($home.'/alone/a-link', array('alpha'));
check('a link named alone is one finding, is not read & is not counted as a link', $ScanTally['Read'] === 0 && $ScanTally['Links'] === 0 && $ScanFindings === array($unreadAs($home.'/alone/a-link', 'It is not a plain file any more, so it was not read.')), json_encode(array($ScanTally, $ScanFindings)));
fresh($home.'/ones'); foreach (array('a', 'b', 'c') as $oneByte) put($home.'/ones/'.$oneByte, 'x');
$keptBatchFiles = $ScanBatchFiles; $keptBatchSize = $ScanBatchSize;
$ScanBatchFiles = 1;
scan($home.'/ones', array('alpha'));
$handedByCount = count($ScannerCalls);
$ScanBatchFiles = $keptBatchFiles; $ScanBatchSize = 1;
scan($home.'/ones', array('alpha'));
$handedBySize = count($ScannerCalls);
$ScanBatchSize = $keptBatchSize;
check('a batch of one file, or of one byte, hands a scanner each file by itself', $handedByCount === 3 && $handedBySize === 3, $handedByCount.' '.$handedBySize);
fresh($base.'/changed', 0755, 'www-data'); foreach (array('a.txt', 'b.txt', 'c.txt') as $changedName) put($base.'/changed/'.$changedName, 'first '.$changedName);
$wasChanged = FALSE;
$ScannerHook = function ($path) use ($base, &$wasChanged) { if ($wasChanged) return; $wasChanged = TRUE; fresh($base.'/changed', 0755, 'www-data'); foreach (array('a.txt', 'b.txt', 'c.txt') as $changedName) put($base.'/changed/'.$changedName, 'EVIL second '.$changedName); };
$ScanBatchFiles = 1;
scan($base.'/changed', array('alpha'));
$ScanBatchFiles = $keptBatchFiles; $ScannerHook = NULL;
check('a folder that is another folder once a scanner has run is recorded, & nothing more of it is read', $wasChanged && $ScanTally['Read'] === 1 && findingsBy('infected') === array() && $ScanFindings === array($unreadAs($base.'/changed', 'The folder changed while it was being scanned, so the rest of it was not read.')), json_encode(array($ScanTally, $ScanFindings)));
// A scan notes what it passed over, fifty times at most. A tmpfs is mounted beneath what is scanned for it, as section 15 mounts one, & unmounted again.
$keptReportLoc = $ReportLoc;
fresh($home.'/noted'); fresh($home.'/noted/own'); mkdir($home.'/noted/mounted'); put($home.'/noted/file.txt', 'clean');
list ($mountStatus, $mountSaid) = runCommand(array('mount', '-t', 'tmpfs', '-o', 'mode=0755', 'tmpfs', mustBeScratch($home.'/noted/mounted')));
$ReportLoc = $home.'/noted/own';
$ScannerCalls = array(); $TestLog = array(); resetScanRecord(); $ScanNotes = array_fill(0, 50, 'A note made earlier.'); $ScanScannerNames = array('alpha'); fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
ob_start(); walkScanTarget($home.'/noted', array('alpha')); ob_end_clean();
check('a scan that has made fifty notes makes no more, & still passes over what it would have noted', $mountStatus === 0 && count($ScanNotes) === 50 && $ScanTally['Elsewhere'] === 1 && $ScanTally['Read'] === 1, json_encode(array($mountSaid, count($ScanNotes), $ScanTally)));
list ($unmountStatus, $unmountSaid) = runCommand(array('umount', mustBeScratch($home.'/noted/mounted')));
fresh($deep.'/own'); mkdir($deep.'/mounted');
list ($deepMountStatus, $deepMountSaid) = runCommand(array('mount', '-t', 'tmpfs', '-o', 'mode=0755', 'tmpfs', mustBeScratch($deep.'/mounted')));
$ReportLoc = $deep.'/own';
scan($home.'/'.str_repeat('d', 200), array('alpha'));
check('what a scan notes of a folder it passed over is cut at 1000 bytes', $deepMountStatus === 0 && $ScanNotes === array(cut($deep.'/mounted').' is another filesystem, so it was not entered. Scan it by naming it.', cut($deep.'/own').' is one of this application\'s own folders, so it was not scanned.'), json_encode(array($deepMountSaid, $ScanNotes)));
list ($deepUnmountStatus, $deepUnmountSaid) = runCommand(array('umount', mustBeScratch($deep.'/mounted')));
check('& both filesystems could be unmounted again', $unmountStatus === 0 && $deepUnmountStatus === 0, $unmountSaid.$deepUnmountSaid);
$ReportLoc = $keptReportLoc;

// 25j. The walk, with a call of PHP's own stood in for. The scan is begun as scan() begins one, & the walk is the one lifted into the namespace.
standInFor('hooked', array('stat', 'scandir', 'lstat', 'function_exists', 'identifyRunningAccount'));
liftFunctionsInto('hooked', $tree.'/protectCore.php', array('walkScanTarget', 'applicationArgumentHandler'), array());
function hookedScan($target, $scanners) {
  global $ScannerCalls, $ScanStageDir, $ScanWorkLoc, $ScanScannerNames, $ScanIdentifier, $TestLog;
  $ScannerCalls = array(); $TestLog = array();
  resetScanRecord();
  $ScanScannerNames = array_values($scanners); $ScanIdentifier = '';
  fresh($ScanWorkLoc.'/Stage', 0700); $ScanStageDir = $ScanWorkLoc.'/Stage';
  ob_start(); $completed = \hooked\walkScanTarget($target, $scanners); ob_end_clean();
  return $completed; }
fresh($home.'/entered'); put($home.'/entered/top.txt', 'top'); fresh($home.'/entered/sub'); put($home.'/entered/sub/inside.txt', 'EVIL inside');
$inSub = $home.'/entered/sub';
setHooks(array('stat' => function ($arguments, $count) use ($inSub) { if (getcwd() !== $inSub) return NULL; $moved = stat('.'); $moved['dev'] = $moved['dev'] + 1; return answer($moved); }));
hookedScan($home.'/entered', array('alpha'));
setHooks(array());
check('a folder that is on another filesystem once it has been entered is counted as elsewhere, & nothing in it is read', $ScanTally['Elsewhere'] === 1 && $ScanTally['Read'] === 1 && $ScanTally['Folders'] === 1 && $ScanFindings === array(), json_encode(array($ScanTally, $ScanFindings)));
setHooks(array('scandir' => function ($arguments, $count) use ($inSub) { return (getcwd() === $inSub) ? answer(FALSE) : NULL; }));
hookedScan($home.'/entered', array('alpha'));
setHooks(array());
check('a folder that cannot be listed is recorded as unread, & is not counted as one that was read', $ScanTally['Folders'] === 1 && $ScanTally['Read'] === 1 && $ScanFindings === array($unreadAs($inSub, 'The folder could not be listed.')), json_encode(array($ScanTally, $ScanFindings)));
fresh($home.'/lost'); foreach (array('a.txt', 'gone.txt', 'z.txt') as $lostName) put($home.'/lost/'.$lostName, 'clean');
setHooks(array('lstat' => function ($arguments, $count) { return ($arguments[0] === 'gone.txt') ? answer(FALSE) : NULL; }));
hookedScan($home.'/lost', array('alpha'));
setHooks(array());
check('a name that is gone by the time it is looked at is passed over with nothing said, & the rest is read', $ScanTally['Read'] === 2 && $ScanTally['Clean'] === 2 && $ScanFindings === array(), json_encode(array($ScanTally, $ScanFindings)));
// PHP opens a file by the path it last resolved its name to, & Documentation/Build/Tests/test_kernel-cli.php measures that. The walk forgets every path before it looks at
// each name, & nothing else does between one file of a folder & the next. Here PHP comes to remember the folder as leading elsewhere while the first
// file is looked at, as it would if a name on the way were a link at that moment. That file cannot be opened. The next is read all the same.
fresh($home.'/remembered'); put($home.'/remembered/a.txt', 'first'); put($home.'/remembered/b.txt', 'second');
fresh($home.'/elsewhere');
$phpRemembers = phpRemembersPaths();
$ledElsewhere = NULL;
setHooks(array('lstat' => function ($arguments, $count) use ($home, &$ledElsewhere) { if ($arguments[0] === 'a.txt' && $ledElsewhere === NULL) $ledElsewhere = rememberElsewhere($home.'/remembered', $home.'/elsewhere'); return NULL; }));
hookedScan($home.'/remembered', array('alpha'));
setHooks(array()); clearstatcache(TRUE);
check('where PHP came to remember a folder as leading elsewhere while one file was looked at, the next file is read all the same', $ledElsewhere === $phpRemembers && $ScanTally['Read'] === ($phpRemembers ? 1 : 2) && $ScanFindings === ($phpRemembers ? array($unreadAs($home.'/remembered/a.txt', 'It could not be opened, or it changed as it was opened.')) : array()), json_encode(array($ledElsewhere, $ScanTally, $ScanFindings)));

// 25k. The handler of commands: who a command is refused to, & what is said as a warning.
// From v0.0.9 the handler asks the kernel's identifyRunningAccount() who is running it, as everything of the kernel's does. Until then it asked posix alone.
$RunningAsRoot = FALSE; $CommandCalls = array(); $TestLog = array();
setHooks(array('identifyRunningAccount' => function ($arguments, $count) { return answer(array(1000, '', '')); }));
ob_start(); $status = \hooked\applicationArgumentHandler('--app-scan-status', '', ''); ob_end_clean();
setHooks(array());
$RunningAsRoot = TRUE;
check('a command is refused to an account the kernel cannot name as an account that is not root', $status === 1 && $CommandCalls === array(array('refused', '--app-scan-status')) && $RefusedTo === array('an account that is not root', 'The command --app-scan-status was refused to an account that is not root, because only root may run it.'), json_encode($RefusedTo));
$RunningAsRoot = FALSE; $CommandCalls = array(); $TestLog = array();
setHooks(array('identifyRunningAccount' => function ($arguments, $count) { return answer(array(1000, 'alice', '/home/alice')); }));
ob_start(); $status = \hooked\applicationArgumentHandler('--app-scan-status', '', ''); ob_end_clean();
setHooks(array());
$RunningAsRoot = TRUE;
check('& to one the kernel names by its name, from v0.0.9', $status === 1 && $CommandCalls === array(array('refused', '--app-scan-status')) && $RefusedTo === array('alice', 'The command --app-scan-status was refused to alice, because only root may run it.'), json_encode($RefusedTo));
$RunningAsRoot = FALSE; $CommandCalls = array(); $TestLog = array();
setHooks(array('identifyRunningAccount' => function ($arguments, $count) { return answer(array(-1, NULL, NULL)); }));
ob_start(); $status = \hooked\applicationArgumentHandler('--app-scan-status', '', ''); ob_end_clean();
setHooks(array());
$RunningAsRoot = TRUE;
check('& a name that is no text is no name', $status === 1 && $RefusedTo === array('an account that is not root', 'The command --app-scan-status was refused to an account that is not root, because only root may run it.'), json_encode($RefusedTo));
list ($status, $printed) = command('--app-nothing', $home, '');
check('a command HRProtect does not have is said as a warning', $status === 2 && $TestLog === array('WARNING!!! The command --app-nothing was supplied, & HRProtect has no such command.'), json_encode($TestLog));
$EngineActive = FALSE;
list ($status, $printed) = command('--app-coverage');
$EngineActive = TRUE;
check('& so is a command that was refused for want of the Engine', $status === 1 && $TestLog === array('WARNING!!! The command --app-coverage was refused, because the Engine is not loaded.'), json_encode($TestLog));

finish('test_hrprotect_scan');
