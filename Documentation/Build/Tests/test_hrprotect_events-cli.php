<?php
// HRProtect v1.0.1 on the HRProprietary Engine v5.1.7. The unit suite of what protectCore.php does with the Event Core.
// The Event Core is the Engine's from v0.0.9, & so are claimPrivateFolder(), eventCoreStanding(), loadEventCore() & noteEvent(), which are
// lifted from the Engine here. The Engine's own test_events_load-cli.php & test_events_engine-cli.php hold those four. What is held here
// is what HRProtect does with them: what each of its commands keeps, says & exits with wherever the core stands.
//
//   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_hrprotect_events-cli.php /path/to/HRProtect
//
// It lifts the functions it tests out of the tree's own protectCore.php & kernel, & has the kernel's own
// verifyCoreComponent() load the tree's own Resources/Engine/Cores/eventCore.php, as protectCore.php does.
//
// What a scan & the quarantine do around an event is not this suite's to test. Each of those is a stand-in here
// that touches nothing: no file is scanned, quarantined, put back or removed by anything in this file.
// performScan() calls the kernel's two removers, so this suite names both as calls it expects & defines both
// as stand-ins that remove nothing & only note what they were asked to remove.
//
// It removes nothing. Each part makes a folder of its own beneath the scratch folder & leaves it there.

// Parts 10d, 11b & 11c were written after v0.0.6, for a change by rule to every line of protectCore.php. For 11b the function that
// answers -v is lifted a second time, into a namespace, where a check stands in for the Pipeline Core being there or not.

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
$Lol = PHP_EOL;
$DirSep = DIRECTORY_SEPARATOR;
$InstLoc = $tree;
$EngineApplicationVersion = '0.0.3';
$RecordEvents = TRUE;
$RequiredEventCoreVersion = '';
$EventLoc = '';
$EventCoreState = $EventCoreNotice = '';
$EventRecordFailed = FALSE;
$DefaultVirusScanner = 'all';
$FileActions = array('quarantine', 'report');
$InfectedFileAction = 'quarantine';
$SuspiciousFileAction = 'report';
$MaxScanFindings = 1000;
$ScanBreakerLimit = 3;
$WriteScanReports = TRUE;
$QuarantineLoc = scratchPath('nowhere/Quarantine');
$ReportLoc = scratchPath('nowhere/Reports');
$ScanStageDir = scratchPath('nowhere/Scans/Stage');
$ScanScratchDir = scratchPath('nowhere/Scans/Scratch');
$ScanStopFile = scratchPath('nowhere/Scans/scan.stop');

$kernelFile = $tree.'/Resources/Kernel/kernel.php';
$entryFile = $tree.'/protectCore.php';
$coreFile = $tree.'/Resources/Engine/Cores/eventCore.php';
$contractFile = $tree.'/Resources/Contract/app-engine-config.php';
if (!is_file($entryFile)) testStop($entryFile.' does not exist, so there is nothing to test.');
if (!is_file($coreFile)) testStop($coreFile.' does not exist, so there is no Event Core to test.');
$coreCalls = forbiddenCallsIn(token_get_all((string)file_get_contents($coreFile)), array());
if (count($coreCalls) > 0) testStop('The Event Core calls '.implode(', ', $coreCalls).', & this suite does not load a core that removes, renames or runs anything.');
liftFunctions($kernelFile, array('getChildFunction', 'purgeSensitiveMemory', 'pathIsTrustedByRoot', 'findAccountDatabaseEntry', 'identifyRunningAccount', 'folderIsHeldForRoot', 'openFileWithoutFollowing', 'printableText', 'sanitizeString', 'sanitize', 'sanitizePath', 'readComponentVersion', 'verifyCoreComponent', 'temporaryPathBeside', 'createFileWithoutFollowing'), array('rename', 'unlink'));
liftFunctions($tree.'/Resources/Engine/engine.php', array('claimPrivateFolder', 'eventCoreStanding', 'loadEventCore', 'noteEvent'), array());
liftFunctions($entryFile, array('applicationVersionReport', 'pipelineShortfall', 'scannerShortfall', 'eventPathFields', 'noteScanFailure', 'resetScanRecord', 'scanIdentifierIsValid', 'recordScanFinding', 'noteScannerHealth', 'scanExitStatus', 'coverageShortfall', 'runRestoreCommand', 'runPurgeCommand', 'runEventsCommand', 'runEventCommand'), array());
liftFunctions($entryFile, array('performScan'), array('removeTreeWithoutFollowing', 'removeFileWithoutFollowing'));
// From v0.0.8. The three functions a check of coverage on a schedule keeps its events with, for part 11d.
liftFunctions($entryFile, array('coveragePartIsRecordable', 'noteCoverageChange', 'noteCoverageBaseline'), array());


// The stand-ins. Each answers what a part told it to answer, notes that it was called, & touches nothing.
$StubCalls = array();
$StubAnswers = array();
$StubPipelineLoads = TRUE;
$StubConfirms = TRUE;
$StubPrepare = array(TRUE, FALSE, '', FALSE);
$StubWalk = array('Completed' => TRUE, 'Tally' => array());
$StubProbe = array(TRUE, FALSE, 'incomplete');
$StubStop = $StubStopsDuringProbe = FALSE;
$PurgeFailures = 0;
// After v0.0.6. What the stand-in for the pipeline was asked with, & whether the stand-in remover says a tree would not go.
$StubFacts = array();
$StubRemovalFails = FALSE;

function engineApplicationEntryPoint() {
  return 'protectCore.php'; }

function loadPipelineCore($pipelineFolderName) {
  global $StubPipelineLoads;
  return array($StubPipelineLoads, 'stubQuarantine'); }

function stubQuarantine($operation, $quarantineFolder, $operationFacts) {
  global $StubCalls, $StubAnswers, $StubFacts;
  $StubCalls[] = array('quarantine pipeline', $operation);
  $StubFacts[] = $operationFacts;
  return isset($StubAnswers[$operation]) ? $StubAnswers[$operation] : array(FALSE, '', 'The stand-in was given no answer for '.$operation.'.'); }

// After v0.0.6. The Pipeline Core's own question, which only part 11b asks, through a stand-in that says what it answers.
function scannerIsInstalled($scannerName) {
  testStop('The Pipeline Core was asked whether '.$scannerName.' is installed, & no check had said what it answers.'); }

function confirmDestructiveAction($promptText, $confirmationSupplied) {
  global $StubConfirms;
  return $StubConfirms; }

function prepareScanFolders() {
  global $StubPrepare;
  return $StubPrepare; }

function saveScanState($scanPhase, $exitStatus, $reportPath) {
  global $StubCalls;
  $StubCalls[] = array('saveScanState', $scanPhase);
  return array(TRUE, ''); }

function watchForScanSignals($watchSignals) {
  return TRUE; }

function walkScanTarget($targetPath, $scannerNames) {
  global $ScanTally, $StubWalk;
  foreach ($StubWalk['Tally'] as $tallyName => $tallyCount) $ScanTally[$tallyName] = $tallyCount;
  return $StubWalk['Completed']; }

function writeScanReport($targetPath, $scannerNames, $startedAt, $exitStatus) {
  return array(TRUE, '/mnt/scratch/nowhere/Reports/Scan-stand-in.json'); }

function printScanSummary($reportPath) {
  return TRUE; }

// Stands in for the file a scanner is handed to learn whether it is working, from v0.0.4. It answers what a part told it to, & notes the scanner.
function probeScanner($scannerName) {
  global $StubCalls, $StubProbe, $StubStop, $StubStopsDuringProbe;
  $StubCalls[] = array('probeScanner', $scannerName);
  if ($StubStopsDuringProbe) $StubStop = TRUE;
  return $StubProbe; }

// Stands in for what says which parts are watching, from v0.0.5. It answers what a part told it to, & notes how it was asked.
// coverageShortfall(), which names what is not watching in a sentence, is the tree's own.
$StubCoverage = array(TRUE, TRUE, array(), array(), FALSE);
$CoverageAsked = array();
function gatherCoverage($probeParts) {
  global $StubCoverage, $CoverageAsked;
  $CoverageAsked[] = $probeParts;
  return $StubCoverage; }

// Stands in for where the scan on a schedule stands, from v0.0.7, which -v reports. It answers what a part told it to.
// Documentation/Build/Tests/test_hrprotect_schedule-cli.php holds the tree's own scheduleCoverageRow() to what it says.
$StubSchedule = array('Part' => 'Scheduled scan', 'Kind' => 'timer', 'Category' => 1, 'State' => 'off', 'Version' => '', 'Note' => 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled.');
$ScheduleAsked = 0;
function scheduleCoverageRow() {
  global $StubSchedule, $ScheduleAsked;
  $ScheduleAsked++;
  return $StubSchedule; }

// Stands in for where the check of coverage on a schedule stands, from v0.0.8, which -v reports as well. It answers what a part told it to.
// Documentation/Build/Tests/test_hrprotect_check-cli.php holds the tree's own checkCoverageRow() to what it says.
$StubCheck = array('Part' => 'Scheduled check', 'Kind' => 'timer', 'Category' => 4, 'State' => 'off', 'Version' => '', 'Note' => 'Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it.');
$CheckAsked = 0;
function checkCoverageRow() {
  global $StubCheck, $CheckAsked;
  $CheckAsked++;
  return $StubCheck; }

// Stands in for whether a scan was asked to stop, from v0.0.4. It answers what a part told it to, or what the stand-in above did.
function scanShouldStop() {
  global $StubStop;
  return $StubStop; }

// These two stand in for the kernel's removers. They remove nothing, & note what they were asked to remove.
function removeTreeWithoutFollowing($treePath) {
  global $StubCalls, $StubRemovalFails;
  $StubCalls[] = array('removeTreeWithoutFollowing', $treePath);
  return $StubRemovalFails ? array(FALSE, 'It would not go.') : array(TRUE, ''); }

function removeFileWithoutFollowing($filePath) {
  global $StubCalls;
  $StubCalls[] = array('removeFileWithoutFollowing', $filePath);
  return array(TRUE, ''); }


// Begins what protectCore.php would call a new command: the Event Core is decided again, & nothing is in the log.
function newCommand() {
  global $EventCoreState, $EventCoreNotice, $EventRecordFailed, $TestLog, $StubCalls, $PurgeFailures, $CoverageAsked, $StubFacts;
  $StubFacts = array();
  $PurgeFailures = $PurgeFailures + count(preg_grep('/^ERROR!!! 40000/', $TestLog));
  $EventCoreState = $EventCoreNotice = '';
  $EventRecordFailed = FALSE;
  $TestLog = array();
  $CoverageAsked = array();
  $StubCalls = array(); }

// Makes a folder for one part, with an Events folder inside it that is root's alone, & points the application at that.
function eventFolder($partName) {
  global $EventLoc;
  makeFolder(scratchPath($partName), 0755);
  $EventLoc = makeFolder(scratchPath($partName.'/Events'), 0700);
  return $EventLoc; }

function dayFile($day) {
  global $EventLoc;
  return $EventLoc.'/Events-'.$day.'.jsonl'; }

function todayFile() {
  return dayFile(gmdate('Ymd')); }

// A day in UTC ends at midnight, & a part that reads today's file must not straddle it.
function awayFromMidnight() {
  if ((int)gmdate('His') >= 235930) sleep(35); }

// What today's file holds, decoded here & not by the Event Core.
function eventsKept() {
  $records = array();
  $lines = is_file(todayFile()) ? file(todayFile(), FILE_IGNORE_NEW_LINES) : array();
  foreach ((array)$lines as $line) $records[] = json_decode($line, TRUE);
  return $records; }

function lastEvent() {
  $records = eventsKept();
  return (count($records) > 0) ? $records[count($records) - 1] : array(); }

// A record as the Event Core would write it, made here so that a part can put any time & any severity in a file.
function fixture($stamp, $changes) {
  static $made = 0;
  $made++;
  return array_merge(array('Record' => 1, 'Id' => 'E'.gmdate('Ymd-His', $stamp).'-'.sprintf('%012x', $made), 'Time' => gmdate('Y-m-d\TH:i:s\Z', $stamp), 'Stamp' => $stamp, 'Host' => 'testhost', 'Version' => '0.0.3', 'Source' => 'scan', 'Kind' => 'test.made', 'Category' => 1, 'Severity' => 'info', 'Summary' => 'A fixture.', 'Subject' => array(), 'Detail' => array()), $changes); }

function lineOf($record) {
  return json_encode(array_merge($record, array('Subject' => (object)$record['Subject'], 'Detail' => (object)$record['Detail'])), JSON_UNESCAPED_SLASHES)."\n"; }

function keepFixture($record) {
  $path = dayFile(gmdate('Ymd', $record['Stamp']));
  $before = is_file($path) ? (string)file_get_contents($path) : '';
  writeScratchFile($path, $before.lineOf($record), 0600);
  return $record; }

// The line --app-events prints for one event.
function listedLine($record) {
  return '  '.$record['Id'].'  '.str_pad($record['Severity'], 10).str_pad($record['Kind'], 22).$record['Summary'].PHP_EOL; }

// Runs a function that prints, & gives back what it returned & what it printed, in that order.
function printed($functionName, $arguments) {
  ob_start();
  $returned = call_user_func_array($functionName, $arguments);
  $said = (string)ob_get_clean();
  return array($returned, $said); }

// The lines of the log that are warnings, & those that are errors.
function logged($kind) {
  global $TestLog;
  return array_values(preg_grep('/^'.preg_quote($kind, '/').'/', $TestLog)); }

// The row -v would print under Protection for a label, or a row saying there is none.
function reportRow($rowLabel) {
  $report = applicationVersionReport();
  $rows = isset($report['SectionsAfterDependencies']['Protection']) ? $report['SectionsAfterDependencies']['Protection'] : array();
  foreach ($rows as $row) if (field($row, 'Label') === $rowLabel) return $row;
  return array('Label' => '<no such row>', 'Text' => '<no such row>', 'Failed' => '<no such row>'); }

// After v0.0.6. The same row from the function as it is lifted into a namespace, where a check stands in for what it calls.
function hookedRow($rowLabel) {
  $report = \hooked\applicationVersionReport();
  $rows = isset($report['SectionsAfterDependencies']['Protection']) ? $report['SectionsAfterDependencies']['Protection'] : array();
  foreach ($rows as $row) if (field($row, 'Label') === $rowLabel) return $row;
  return array('Label' => '<no such row>', 'Text' => '<no such row>', 'Failed' => '<no such row>'); }

// What a stand-in answers in place of the call it stands in for, & text as printableText() leaves it where it is asked to cut.
function answer($value) {
  return array('answer', $value); }

function cut($text) {
  return substr($text, 0, 1000).'...'; }

function plainFacts($changes) {
  return array_merge(array('Source' => 'scan', 'Kind' => 'test.made', 'Category' => 1, 'Severity' => 'info', 'Summary' => 'A test made this event.'), $changes); }


// Part 0. What this suite stands on, & what the tree says of the Event Core without running anything.
$entrySource = (string)file_get_contents($entryFile);
$contractSource = (string)file_get_contents($contractFile);
$templateSource = (string)file_get_contents($tree.'/Resources/Contract/config-template.php');
$configSource = (string)file_get_contents($tree.'/Resources/config.php');
$pinFound = preg_match('/^\s*\$RequiredEventCoreVersion = \'v([0-9]+\.[0-9]+\.[0-9]+(?:ur|r)?)\';$/m', $entrySource, $pinMatch);
$RequiredEventCoreVersion = ($pinFound === 1) ? $pinMatch[1] : '';
check('protectCore.php pins the Event Core, & the pin is the version the core declares', $pinFound === 1 && readComponentVersion('Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'eventCore.php', 'EventCoreVersion') === $RequiredEventCoreVersion, $RequiredEventCoreVersion);
check('the contract names no file for that pin, from v0.0.9, because the core is the Engine\'s & the Engine knows where its own is', strpos($contractSource, "'EventCoreVersion'") === FALSE);
check('the contract gives the Events folder the root-only role', strpos($contractSource, "'EventLoc' => 'root-only'") !== FALSE);
$engineTemplateSource = (string)file_get_contents($tree.'/Resources/Engine/config-template.php');
check('the setting is the Engine\'s from v0.0.9: it is in the Engine\'s half of the template & in config.php, & in neither HRProtect\'s half nor its model', preg_match('/^\$RecordEvents = TRUE;$/m', $engineTemplateSource) === 1 && preg_match('/^\$RecordEvents = TRUE;$/m', $configSource) === 1 && strpos($templateSource, '$RecordEvents') === FALSE && strpos($entrySource, "'RecordEvents'") === FALSE);
// The version is read out of protectCore.php, so a release that moves it has nothing to type here. Until v1.0.0 it was typed here, as v0.0.9.
$requiredConfigFound = preg_match('/^\s*\$RequiredConfigVersion = \'(v[0-9]+\.[0-9]+\.[0-9]+)\';$/m', $entrySource, $requiredConfigMatch);
$requiredConfigStamp = ($requiredConfigFound === 1) ? preg_quote($requiredConfigMatch[1], '/') : 'no version';
check('the template & config.php are both of the version protectCore.php requires', $requiredConfigFound === 1 && preg_match('/^\$ConfigVersion = \''.$requiredConfigStamp.'\';$/m', $templateSource) === 1 && preg_match('/^\$ConfigVersion = \''.$requiredConfigStamp.'\';$/m', $configSource) === 1, $requiredConfigStamp);
check('the Event Core calls nothing that removes, renames or runs a command', $coreCalls === array());
check('no function of the Event Core is defined before protectCore.php loads it', !function_exists('recordEvent') && !function_exists('readEvents') && !function_exists('eventSeverityRank'));
$detachedCalls = preg_match_all('/\$failureWasNoted = noteScanFailure\(\$targetPath, [^;]*, TRUE\);/', $entrySource, $detachedMatches);
check('read in the source & not run: a scan in the background keeps an event in each of the three places it can fail to start', $detachedCalls === 3, (string)$detachedCalls);


// Part 1. The Event Core switched off. Nothing is loaded, nothing is said, & no function of the core is called.
newCommand();
eventFolder('p01');
$RecordEvents = FALSE;
check('a core that is switched off stands as off, & says which setting did it', eventCoreStanding() === array('off', $RequiredEventCoreVersion, '--Record Events-- is FALSE in config.php.'), json_encode(eventCoreStanding()));
check('it is not loaded', loadEventCore() === array(FALSE, 'off', '--Record Events-- is FALSE in config.php.') && !function_exists('recordEvent'));
check('an event is not kept, & that is all', noteEvent(plainFacts(array())) === FALSE && noteEvent(plainFacts(array())) === FALSE && !file_exists(todayFile()));
check('nothing is logged about a record that was switched off on purpose', $TestLog === array(), json_encode($TestLog));
list ($offStatus, $offSaid) = printed('runEventsCommand', array('', ''));
check('--app-events says the record is switched off, & exits 2', $offStatus === 2 && strpos($offSaid, 'The event record cannot be read, because the Event Core is off. --Record Events-- is FALSE in config.php.') !== FALSE, $offSaid);
list ($offStatus, $offSaid) = printed('runEventCommand', array('E20261116-153000-0123456789ab'));
check('--app-event says the same, & exits 2', $offStatus === 2 && strpos($offSaid, 'The event record cannot be read, because the Event Core is off. --Record Events-- is FALSE in config.php.') !== FALSE, $offSaid);
$offReport = applicationVersionReport();
check('HRProtect\'s own section of -v holds no row of the Event Core, from v0.0.9, & does not list the record with what is switched off, because the Engine\'s report does both', reportRow('Event Core') === array('Label' => '<no such row>', 'Text' => '<no such row>', 'Failed' => '<no such row>') && field($offReport, 'SwitchedOff') === array(array('Scan on a schedule', 'Scheduled Scan Paths')), json_encode(field($offReport, 'SwitchedOff')));
newCommand();
unset($RecordEvents);
check('a setting that is not there at all is a record that is switched off', field(eventCoreStanding(), 0) === 'off' && noteEvent(plainFacts(array())) === FALSE && $TestLog === array());
$RecordEvents = TRUE;


// Part 2. The Event Core detached. A command warns once & goes on.
newCommand();
makeFolder(scratchPath('inst-detached'), 0755);
makeFolder(scratchPath('inst-detached/Resources'), 0755);
$InstLoc = scratchPath('inst-detached');
eventFolder('p02');
$detachedWarning = 'WARNING!!! The event record is neither written to nor read by this command, because the Event Core is detached. Resources/Engine/Cores/eventCore.php is not installed.';
check('a core that is not installed stands as detached', eventCoreStanding() === array('detached', 'not installed', 'Resources/Engine/Cores/eventCore.php is not installed.'), json_encode(eventCoreStanding()));
check('nothing is logged by asking where it stands', $TestLog === array());
check('it is not loaded, & says why', loadEventCore() === array(FALSE, 'detached', 'Resources/Engine/Cores/eventCore.php is not installed.') && !function_exists('recordEvent'));
check('three events are not kept', noteEvent(plainFacts(array())) === FALSE && noteEvent(plainFacts(array())) === FALSE && noteEvent(plainFacts(array())) === FALSE && !file_exists(todayFile()));
list ($detachedStatus, $detachedSaid) = printed('runEventsCommand', array('7', 'high'));
check('--app-events says the core is detached, points at -v & exits 2', $detachedStatus === 2 && $detachedSaid === PHP_EOL.'The event record cannot be read, because the Event Core is detached. Resources/Engine/Cores/eventCore.php is not installed.'.PHP_EOL.PHP_EOL.'  php protectCore.php -v    Says where the Event Core stands.'.PHP_EOL.PHP_EOL, $detachedSaid);
list ($detachedStatus, $detachedSaid) = printed('runEventCommand', array('E20261116-153000-0123456789ab'));
check('--app-event says the same & exits 2', $detachedStatus === 2 && strpos($detachedSaid, 'The event record cannot be read, because the Event Core is detached.') !== FALSE);
check('the command warned once, however much it had to keep or to read', $TestLog === array($detachedWarning), json_encode($TestLog));
newCommand();
noteEvent(plainFacts(array()));
check('the next command warns once again', $TestLog === array($detachedWarning));
check('HRProtect\'s own section of -v holds no row of a core that is not installed either', reportRow('Event Core') === array('Label' => '<no such row>', 'Text' => '<no such row>', 'Failed' => '<no such row>'), json_encode(reportRow('Event Core')));


// Part 3. The Event Core refused. A file that is there & is not the version pinned is never loaded.
newCommand();
makeFolder(scratchPath('inst-other'), 0755);
makeFolder(scratchPath('inst-other/Resources'), 0755);
makeFolder(scratchPath('inst-other/Resources/Engine/Cores'), 0755);
writeScratchFile(scratchPath('inst-other/Resources/Engine/Cores/eventCore.php'), "<?php\n\$EventCoreVersion = 'v9.9.9';\nfunction otherCoreWasLoaded() { return TRUE; }\n", 0644);
$InstLoc = scratchPath('inst-other');
eventFolder('p03');
$otherNotice = 'It reports v9.9.9 & the application requires v'.$RequiredEventCoreVersion.'.';
check('a core of another version stands as refused, & says both versions', eventCoreStanding() === array('refused', '9.9.9', $otherNotice), json_encode(eventCoreStanding()));
check('it is not loaded', loadEventCore() === array(FALSE, 'refused', $otherNotice) && !function_exists('otherCoreWasLoaded') && !function_exists('recordEvent'));
check('an event is not kept, & the command warns once', noteEvent(plainFacts(array())) === FALSE && noteEvent(plainFacts(array())) === FALSE && $TestLog === array('WARNING!!! The event record is neither written to nor read by this command, because the Event Core is refused. '.$otherNotice), json_encode($TestLog));
check('nor of one that is refused', reportRow('Event Core') === array('Label' => '<no such row>', 'Text' => '<no such row>', 'Failed' => '<no such row>'), json_encode(reportRow('Event Core')));
newCommand();
makeFolder(scratchPath('inst-bare'), 0755);
makeFolder(scratchPath('inst-bare/Resources'), 0755);
makeFolder(scratchPath('inst-bare/Resources/Engine/Cores'), 0755);
writeScratchFile(scratchPath('inst-bare/Resources/Engine/Cores/eventCore.php'), "<?php\nfunction bareCoreWasLoaded() { return TRUE; }\n", 0644);
$InstLoc = scratchPath('inst-bare');
check('a core that reports no version stands as refused, & is not loaded', eventCoreStanding() === array('refused', 'no version', 'It reports no version.') && loadEventCore() === array(FALSE, 'refused', 'It reports no version.') && !function_exists('bareCoreWasLoaded'));
check('& the command warns once', noteEvent(plainFacts(array())) === FALSE && $TestLog === array('WARNING!!! The event record is neither written to nor read by this command, because the Event Core is refused. It reports no version.'), json_encode($TestLog));
check('through all of that no function of the Event Core was called, because none exists yet', !function_exists('recordEvent') && !function_exists('readEvents') && !function_exists('findEvent') && !function_exists('eventSeverityRank') && !function_exists('eventIdentifierIsValid') && !function_exists('eventLineOf'));
$InstLoc = $tree;


// Part 4. The Event Core ready.
newCommand();
eventFolder('p04');
awayFromMidnight();
check('the tree\'s own core stands as ready', eventCoreStanding() === array('ready', $RequiredEventCoreVersion, ''), json_encode(eventCoreStanding()));
check('asking where it stands loads nothing', !function_exists('recordEvent'));
check('it is loaded by the kernel, & the folder is root\'s alone', loadEventCore() === array(TRUE, 'ready', '') && function_exists('recordEvent') && function_exists('readEvents') && function_exists('findEvent'));
check('the kernel published the version the core declares', isset($EventCoreVersion) && $EventCoreVersion === 'v'.$RequiredEventCoreVersion);
check('an event is kept', noteEvent(plainFacts(array('Summary' => 'The first event.'))) === TRUE && count(eventsKept()) === 1 && field(lastEvent(), 'Summary') === 'The first event.' && field(lastEvent(), 'Version') === '0.0.3');
check('what was kept is an event the core reads back', eventRecordIsValid(lastEvent()) === TRUE);
check('nothing was logged', $TestLog === array(), json_encode($TestLog));
check('a file is named twice, once for a person & once for a program', eventPathFields("/srv/a\nb \x1B[2J.php") === array('Path' => '/srv/a?b ?[2J.php', 'PathEncoded' => base64_encode("/srv/a\nb \x1B[2J.php")));
check('a name of 4096 bytes is cut for a person & whole for a program', eventPathFields('/'.str_repeat('n', 4095)) === array('Path' => '/'.str_repeat('n', 999).'...', 'PathEncoded' => base64_encode('/'.str_repeat('n', 4095))));
check('-v counts what the Events folder holds, & its own section holds no row of the core, which the Engine\'s report has', reportRow('Event Core') === array('Label' => '<no such row>', 'Text' => '<no such row>', 'Failed' => '<no such row>') && reportRow('Events') === array('Label' => 'Events', 'Text' => 'OK, holds 1 file(s), at '.$EventLoc, 'Failed' => FALSE), json_encode(array(reportRow('Event Core'), reportRow('Events'))));
$RunningAsRoot = FALSE;
check('-v tells an account that is not root only that the folder is closed to it', reportRow('Events') === array('Label' => 'Events', 'Text' => 'OK, closed to every account but root', 'Failed' => FALSE));
$RunningAsRoot = TRUE;
newCommand();
makeFolder(scratchPath('p04b'), 0755);
$EventLoc = scratchPath('p04b/Events');
check('-v says a folder that is not there yet is not a failure', reportRow('Events') === array('Label' => 'Events', 'Text' => 'NOT PRESENT, -fp or the first scan creates it', 'Failed' => FALSE));
check('a folder that is missing is made, & only root can open it', loadEventCore() === array(TRUE, 'ready', '') && is_dir($EventLoc) && fileowner($EventLoc) === 0 && (fileperms($EventLoc) & 0777) === 0700);
check('& an event is kept in it', noteEvent(plainFacts(array())) === TRUE && count(eventsKept()) === 1 && $TestLog === array());


// Part 5. The Event Core unable. It is loaded, & the folder is not root's alone.
newCommand();
makeFolder(scratchPath('p05'), 0775);
$EventLoc = scratchPath('p05/Events');
$unableNotice = 'Another account could replace '.$EventLoc.'. '.scratchPath('p05').' can be written by an account other than root.';
check('a folder another account could replace makes the core unable, & nothing is made there', loadEventCore() === array(FALSE, 'unable', $unableNotice) && !file_exists($EventLoc), json_encode(loadEventCore()));
check('an event is not kept, & the command warns once', noteEvent(plainFacts(array())) === FALSE && noteEvent(plainFacts(array())) === FALSE && $TestLog === array('WARNING!!! The event record is neither written to nor read by this command, because the Event Core is unable. '.$unableNotice), json_encode($TestLog));
list ($unableStatus, $unableSaid) = printed('runEventsCommand', array('', ''));
check('--app-events says the core is unable & exits 2', $unableStatus === 2 && strpos($unableSaid, 'The event record cannot be read, because the Event Core is unable. '.$unableNotice) !== FALSE, $unableSaid);
newCommand();
makeFolder(scratchPath('p05b'), 0755);
$EventLoc = makeFolder(scratchPath('p05b/Events'), 0755);
check('a folder other accounts can open makes the core unable, & the folder is left as it is', loadEventCore() === array(FALSE, 'unable', $EventLoc.' can be opened by an account other than root. Run -fp as root.') && (fileperms($EventLoc) & 0777) === 0755);
check('-v reports that folder as a failure', reportRow('Events') === array('Label' => 'Events', 'Text' => 'OPEN TO ANOTHER ACCOUNT at '.$EventLoc.', run -fp as root', 'Failed' => TRUE), json_encode(reportRow('Events')));


// Part 6. An event that cannot be written while the core is ready. A command warns once & goes on.
newCommand();
eventFolder('p06');
awayFromMidnight();
writeScratchFile(todayFile(), '', 0640);
$looseNotice = 'An event was not kept, because '.todayFile().' is not root\'s alone.';
check('an event is not kept in a file other accounts can read', noteEvent(plainFacts(array())) === FALSE && file_get_contents(todayFile()) === '');
check('the command warns once, with the reason', $TestLog === array('WARNING!!! An event could not be written to the event record, & no other that cannot be is said by this command. '.$looseNotice), json_encode($TestLog));
check('two more that cannot be written are not kept, & nothing more is said', noteEvent(plainFacts(array())) === FALSE && noteEvent(plainFacts(array())) === FALSE && count($TestLog) === 1);
newCommand();
check('the next command warns once again', noteEvent(plainFacts(array())) === FALSE && count($TestLog) === 1);
newCommand();
eventFolder('p06b');
check('an event with a fact out of range is not kept, & the warning says which', noteEvent(plainFacts(array('Source' => 'Not A Source'))) === FALSE && $TestLog === array('WARNING!!! An event could not be written to the event record, & no other that cannot be is said by this command. An event was not kept, because its Source is not a name the Event Core accepts.') && !file_exists(todayFile()), json_encode($TestLog));
check('an event that is well formed is still kept afterwards', noteEvent(plainFacts(array())) === TRUE && count(eventsKept()) === 1 && count($TestLog) === 1);


// Part 7. --app-events.
newCommand();
eventFolder('p07');
$now = time();
$tenDays = keepFixture(fixture($now - 10 * 86400, array('Summary' => 'Ten days ago.', 'Severity' => 'low')));
$threeDays = keepFixture(fixture($now - 3 * 86400, array('Summary' => 'Three days ago.', 'Severity' => 'critical', 'Kind' => 'file.infected')));
$twoHours = keepFixture(fixture($now - 7200, array('Summary' => 'Two hours ago.', 'Severity' => 'high', 'Kind' => 'file.suspicious')));
$halfMinute = keepFixture(fixture($now - 30, array('Summary' => 'Half a minute ago.')));
// One event is kept twenty minutes past 3000 days ago & one twenty minutes short of it. Both are info, so no list of a higher severity shows either.
$pastTheDays = keepFixture(fixture($now - 3000 * 86400 - 1200, array('Summary' => 'Twenty minutes past 3000 days ago.')));
$shortOfTheDays = keepFixture(fixture($now - 3000 * 86400 + 1200, array('Summary' => 'Twenty minutes short of 3000 days ago.')));
$listHead = PHP_EOL.'Events of the last %s day(s), %s & above, oldest first. An identifier begins with the day & the time in UTC.'.PHP_EOL.PHP_EOL;
$listTail = PHP_EOL.'  php protectCore.php --app-event ID    Show everything one event holds.'.PHP_EOL.PHP_EOL;
list ($listStatus, $listSaid) = printed('runEventsCommand', array('', ''));
check('with nothing typed it lists the last day, info & above, oldest first, & exits 0', $listStatus === 0 && $listSaid === sprintf($listHead, '1', 'info').listedLine($twoHours).listedLine($halfMinute).PHP_EOL.'  2 event(s) are shown.'.PHP_EOL.$listTail, $listSaid);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('7', ''));
check('days look further back', $listStatus === 0 && $listSaid === sprintf($listHead, '7', 'info').listedLine($threeDays).listedLine($twoHours).listedLine($halfMinute).PHP_EOL.'  3 event(s) are shown.'.PHP_EOL.$listTail, $listSaid);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('7', 'high'));
check('a severity leaves out what is less severe', $listStatus === 0 && $listSaid === sprintf($listHead, '7', 'high').listedLine($threeDays).listedLine($twoHours).PHP_EOL.'  2 event(s) are shown.'.PHP_EOL.$listTail, $listSaid);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('high', ''));
check('a severity typed where the days go is the severity, of the last day', $listStatus === 0 && $listSaid === sprintf($listHead, '1', 'high').listedLine($twoHours).PHP_EOL.'  1 event(s) are shown.'.PHP_EOL.$listTail, $listSaid);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('30', 'CRITICAL'));
check('a severity is read whatever its case', $listStatus === 0 && $listSaid === sprintf($listHead, '30', 'critical').listedLine($threeDays).PHP_EOL.'  1 event(s) are shown.'.PHP_EOL.$listTail, $listSaid);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('3660', 'low'));
check('3660 days is the most that may be asked for, & is accepted', $listStatus === 0 && $listSaid === sprintf($listHead, '3660', 'low').listedLine($tenDays).listedLine($threeDays).listedLine($twoHours).PHP_EOL.'  3 event(s) are shown.'.PHP_EOL.$listTail, $listSaid);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('3000', ''));
check('a day is 86400 seconds, so 3000 days back lists an event twenty minutes short of that & not one twenty minutes past it', $listStatus === 0 && $listSaid === sprintf($listHead, '3000', 'info').listedLine($shortOfTheDays).listedLine($tenDays).listedLine($threeDays).listedLine($twoHours).listedLine($halfMinute).PHP_EOL.'  5 event(s) are shown.'.PHP_EOL.$listTail, $listSaid);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('info', ''));
check('info typed where the days go is the severity too, though it ranks lowest', $listStatus === 0 && $listSaid === sprintf($listHead, '1', 'info').listedLine($twoHours).listedLine($halfMinute).PHP_EOL.'  2 event(s) are shown.'.PHP_EOL.$listTail, $listSaid);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('1', 'info'));
check('info typed as the severity is accepted, & leaves nothing out', $listStatus === 0 && $listSaid === sprintf($listHead, '1', 'info').listedLine($twoHours).listedLine($halfMinute).PHP_EOL.'  2 event(s) are shown.'.PHP_EOL.$listTail, $listSaid);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('1', 'critical'));
check('where nothing matched it says so, & exits 0', $listStatus === 0 && $listSaid === sprintf($listHead, '1', 'critical').'  No event matched.'.PHP_EOL.PHP_EOL.'  0 event(s) are shown.'.PHP_EOL.$listTail, $listSaid);
$refusedSaid = PHP_EOL.'What followed --app-events was refused.'.PHP_EOL.PHP_EOL.'  php protectCore.php --app-events [DAYS] [SEVERITY]'.PHP_EOL.PHP_EOL.'Days are a whole number from 1 to 3660, & a severity is info, low, medium, high or critical.'.PHP_EOL.PHP_EOL;
foreach (array('no days at all' => array('0', ''), 'more days than 3660' => array('3661', ''), 'five digits' => array('12345', ''), 'a dash before the days, which sanitize() takes' => array('-3', ''), 'days that are not whole' => array('7.5', ''), 'a word that is neither' => array('seven', ''), 'a severity nobody ranks' => array('7', 'urgent'), 'a severity with a space in it' => array('7', 'hi gh'), 'a severity with a bracket after it' => array('7', 'high)'), 'two severities' => array('high', 'low'), 'days where the severity goes' => array('high', '7')) as $why => $typed) {
  list ($listStatus, $listSaid) = printed('runEventsCommand', $typed);
  check('what was typed with '.$why.' is refused, & exits 2', $listStatus === 2 && $listSaid === $refusedSaid, $listSaid); }
check('reading logged nothing', $TestLog === array(), json_encode($TestLog));

newCommand();
eventFolder('p07b');
$accent = keepFixture(fixture($now - 60, array('Summary' => "A file named caf\xC3\xA9.txt was found.")));
list ($listStatus, $listSaid) = printed('runEventsCommand', array('', ''));
check('a letter outside ASCII in a summary is listed as it is', $listStatus === 0 && strpos($listSaid, listedLine($accent)) !== FALSE);
writeScratchFile(dayFile(gmdate('Ymd', $now - 2 * 86400)), lineOf(fixture($now - 2 * 86400, array('Summary' => 'In a file others can read.'))), 0640);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('5', ''));
check('a day that could not be read is said, the other days are listed, & it exits 2', $listStatus === 2 && $listSaid === sprintf($listHead, '5', 'info').listedLine($accent).PHP_EOL.'  1 event(s) are shown.'.PHP_EOL.'  The record of '.gmdate('Ymd', $now - 2 * 86400).' could not be read.'.PHP_EOL.$listTail, $listSaid);

newCommand();
eventFolder('p07c');
writeScratchFile(dayFile(gmdate('Ymd', $now)), lineOf(fixture($now - 5, array())), 0640);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('', ''));
check('where nothing could be read it does not say that nothing matched', $listStatus === 2 && strpos($listSaid, 'No event matched.') === FALSE && strpos($listSaid, '  0 event(s) are shown.'.PHP_EOL) !== FALSE && strpos($listSaid, 'could not be read.') !== FALSE, $listSaid);

newCommand();
eventFolder('p07d');
$manyRecords = array();
for ($number = 1; $number <= 520; $number++) $manyRecords[$number] = keepFixture(fixture($now - 1000 + $number, array('Summary' => 'Number '.$number.'.')));
list ($listStatus, $listSaid) = printed('runEventsCommand', array('2', ''));
check('the newest 500 are listed where more matched, & a line says so', $listStatus === 0 && substr_count($listSaid, 'test.made') === 500 && strpos($listSaid, listedLine($manyRecords[21])) !== FALSE && strpos($listSaid, listedLine($manyRecords[20])) === FALSE && strpos($listSaid, listedLine($manyRecords[520])) !== FALSE && strpos($listSaid, '  500 event(s) are shown.'.PHP_EOL.'  520 event(s) matched & the newest 500 are given.'.PHP_EOL) !== FALSE, substr($listSaid, -300));


newCommand();
eventFolder('p07e');
awayFromMidnight();
// Text is cut between two characters, so a letter of two bytes across the thousandth byte leaves 999 bytes & three dots.
$cutSummary = 'a'.str_repeat("\xC3\xA9", 499).'...';
check('a summary too long to keep whole is kept cut, & three dots say so', noteEvent(plainFacts(array('Summary' => 'a'.str_repeat("\xC3\xA9", 600)))) === TRUE && field(lastEvent(), 'Summary') === $cutSummary && strlen($cutSummary) === 1002);
list ($listStatus, $listSaid) = printed('runEventsCommand', array('', ''));
check('a summary that was cut is listed exactly as it was kept, & is not cut a second time', $listStatus === 0 && strpos($listSaid, str_pad('test.made', 22).$cutSummary.PHP_EOL) !== FALSE, substr($listSaid, -80));

newCommand();
// A folder five folders deep, each with a name of 201 characters, so that a sentence naming it is longer than text is ever cut at.
$deepName = 'p07f';
makeFolder(scratchPath($deepName), 0755);
foreach (array('a', 'b', 'c', 'd', 'e') as $letter) {
  $deepName = $deepName.'/'.$letter.str_repeat('n', 200);
  makeFolder(scratchPath($deepName), 0755); }
$EventLoc = makeFolder(scratchPath($deepName.'/Events'), 0700);
check('the core is ready where its folder is root\'s alone, however long the name of it', loadEventCore() === array(TRUE, 'ready', '') && strlen($EventLoc) > 1000);
chmod(scratchPath('p07f'), 0775);
clearstatcache();
$heldNote = 'No event was read. Another account could replace '.$EventLoc.'. '.scratchPath('p07f').' can be written by an account other than root.';
list ($listStatus, $listSaid) = printed('runEventsCommand', array('', ''));
check('where the folder stops being root\'s alone after the command found the core ready, nothing is read, the reason is said whole & it exits 2', $listStatus === 2 && $listSaid === sprintf($listHead, '1', 'info').PHP_EOL.'  0 event(s) are shown.'.PHP_EOL.'  '.$heldNote.PHP_EOL.$listTail, substr($listSaid, 0, 300));
check('& that is not logged, because the command said it', $TestLog === array(), json_encode($TestLog));


// Part 8. --app-event.
newCommand();
eventFolder('p08');
$shown = keepFixture(fixture($now - 90, array('Summary' => "A file named caf\xC3\xA9.txt was found.", 'Severity' => 'high', 'Kind' => 'file.infected', 'Subject' => array('Path' => "/srv/caf\xC3\xA9.txt", 'PathEncoded' => base64_encode("/srv/caf\xC3\xA9.txt")), 'Detail' => array('Outcome' => 'quarantined', 'Lines' => array('one', 'two')))));
keepFixture(fixture($now - 80, array('Summary' => 'Another event.')));
list ($showStatus, $showSaid) = printed('runEventCommand', array($shown['Id']));
check('an event is shown whole, as JSON spread over lines, & it exits 0', $showStatus === 0 && $showSaid === PHP_EOL.eventLineOf($shown, TRUE).PHP_EOL.PHP_EOL && json_decode(trim($showSaid), TRUE) === $shown, $showSaid);
check('what is shown is ASCII, so nothing an event names acts on a terminal', preg_match('/^[\x20-\x7E\n]+$/D', $showSaid) === 1 && strpos($showSaid, 'caf'.chr(92).'u00e9') !== FALSE, $showSaid);
list ($showStatus, $showSaid) = printed('runEventCommand', array(''));
check('with no identifier it says what to type, & exits 2', $showStatus === 2 && strpos($showSaid, 'Name the event to show.') !== FALSE && strpos($showSaid, '  php protectCore.php --app-event ID') !== FALSE);
foreach (array('a word' => 'yesterday', 'an identifier cut short' => 'E20261116-153000-0123', 'an identifier in capitals' => 'E20261116-153000-0123456789AB') as $why => $typedIdentifier) {
  list ($showStatus, $showSaid) = printed('runEventCommand', array($typedIdentifier));
  check('what is typed as '.$why.' is refused, & exits 2', $showStatus === 2 && $showSaid === PHP_EOL.$typedIdentifier.' is not the identifier of an event.'.PHP_EOL.PHP_EOL, $showSaid); }
list ($showStatus, $showSaid) = printed('runEventCommand', array($shown['Id'].';'));
check('an identifier sanitize() would change is refused & not used as another, & exits 2', $showStatus === 2 && $showSaid === PHP_EOL.$shown['Id'].'; is not the identifier of an event.'.PHP_EOL.PHP_EOL, $showSaid);
list ($showStatus, $showSaid) = printed('runEventCommand', array("E20261116-153000-0123456789ab\x1B[2J"));
check('what is typed is made printable before it is said back', $showStatus === 2 && $showSaid === PHP_EOL.'E20261116-153000-0123456789ab?[2J is not the identifier of an event.'.PHP_EOL.PHP_EOL, bin2hex($showSaid));
list ($showStatus, $showSaid) = printed('runEventCommand', array(str_repeat('A', 3000)));
check('what is typed at great length is cut before it is said back', $showStatus === 2 && $showSaid === PHP_EOL.str_repeat('A', 1000).'... is not the identifier of an event.'.PHP_EOL.PHP_EOL, (string)strlen($showSaid));
$absentIdentifier = 'E'.gmdate('Ymd-His', $now - 90).'-ffffffffffff';
list ($showStatus, $showSaid) = printed('runEventCommand', array($absentIdentifier));
check('an identifier the record does not hold is said to be absent, & exits 2', $showStatus === 2 && $showSaid === PHP_EOL.'The event record holds no event '.$absentIdentifier.'.'.PHP_EOL.PHP_EOL, $showSaid);
check('showing logged nothing', $TestLog === array(), json_encode($TestLog));


// Part 9. What a scan keeps of a file it found. The Quarantine pipeline is a stand-in.
$foundPath = "/srv/www/up/evil\n\x1B[2J.php";
$shownFound = '/srv/www/up/evil??[2J.php';
$elevenLines = array();
for ($number = 1; $number <= 11; $number++) $elevenLines[] = 'alpha: line '.$number;
$staged = array('Path' => $foundPath, 'Identity' => array());
$findings = array(
  'an infected file that was quarantined' => array('infected', 'quarantine', 'report', array(TRUE, '20261116-101010-aaaaaaaaaaaa', ''), 'high', 'quarantined', 'A scan found '.$shownFound.' infected & quarantined it as 20261116-101010-aaaaaaaaaaaa.', '20261116-101010-aaaaaaaaaaaa', ''),
  'an infected file that could not be quarantined' => array('infected', 'quarantine', 'report', array(FALSE, '', 'The quarantine has no room.'), 'critical', 'left', 'A scan found '.$shownFound.' infected & could not quarantine it.', '', 'The quarantine has no room.'),
  'an infected file config.php says to report' => array('infected', 'report', 'report', array(FALSE, '', ''), 'high', 'reported', 'A scan found '.$shownFound.' infected & left it where it is, as config.php says.', '', ''),
  'a suspicious file config.php says to report' => array('suspicious', 'quarantine', 'report', array(FALSE, '', ''), 'medium', 'reported', 'A scan found '.$shownFound.' suspicious & left it where it is, as config.php says.', '', ''),
  'a suspicious file that was quarantined' => array('suspicious', 'quarantine', 'quarantine', array(TRUE, '20261116-101011-bbbbbbbbbbbb', ''), 'medium', 'quarantined', 'A scan found '.$shownFound.' suspicious & quarantined it as 20261116-101011-bbbbbbbbbbbb.', '20261116-101011-bbbbbbbbbbbb', ''),
  'a suspicious file that could not be quarantined' => array('suspicious', 'quarantine', 'quarantine', array(FALSE, '', 'The quarantine has no room.'), 'high', 'left', 'A scan found '.$shownFound.' suspicious & could not quarantine it.', '', 'The quarantine has no room.'));
$partNumber = 0;
foreach ($findings as $why => $finding) {
  $partNumber++;
  newCommand();
  eventFolder('p09-'.$partNumber);
  awayFromMidnight();
  resetScanRecord();
  $ScanIdentifier = '20261116-090000-cccccccccccc';
  $InfectedFileAction = $finding[1];
  $SuspiciousFileAction = $finding[2];
  $StubAnswers = array('quarantine' => $finding[3]);
  list ($findingRecorded, $findingSaid) = printed('recordScanFinding', array($staged, $finding[0], array('alpha' => $finding[0]), $elevenLines));
  $kept = lastEvent();
  check($why.' is one event, of the kind & the severity ABOUT_EVENTS.txt gives it', $findingRecorded === TRUE && count(eventsKept()) === 1 && field($kept, 'Source') === 'scan' && field($kept, 'Kind') === 'file.'.$finding[0] && field($kept, 'Category') === 1 && field($kept, 'Severity') === $finding[4], json_encode(array(field($kept, 'Kind'), field($kept, 'Severity'))));
  check('its summary is the sentence the log was given', field($kept, 'Summary') === $finding[6] && in_array('WARNING!!! '.$finding[6], $TestLog, TRUE), (string)field($kept, 'Summary'));
  check('its subject names the file twice, the scan & the quarantined file', field($kept, 'Subject') === array('Path' => $shownFound, 'PathEncoded' => base64_encode($foundPath), 'ScanId' => '20261116-090000-cccccccccccc', 'QuarantineId' => $finding[7]), json_encode(field($kept, 'Subject')));
  check('its detail says what became of the file, what each scanner called it, the first eight lines & how many there were', field($kept, 'Detail') === array('Outcome' => $finding[5], 'Scanners' => array('alpha' => $finding[0]), 'Lines' => array_slice($elevenLines, 0, 8), 'LineCount' => 11, 'Notice' => $finding[8]), json_encode(field($kept, 'Detail')));
  check('the finding itself still holds every line, for the report', count($ScanFindings) === 1 && field(field($ScanFindings, 0), 'Lines') === $elevenLines && field(field($ScanFindings, 0), 'Outcome') === $finding[5] && $ScanTally[ucfirst($finding[0])] === 1);
  check('a file left where it should not be is still an error, & one that was dealt with is not', count(logged('ERROR!!! 50002')) === ($finding[5] === 'left' ? 1 : 0)); }
$InfectedFileAction = 'quarantine';
$SuspiciousFileAction = 'report';

newCommand();
eventFolder('p09-incomplete');
resetScanRecord();
$ScanIdentifier = '20261116-090000-cccccccccccc';
list ($findingRecorded, $findingSaid) = printed('recordScanFinding', array($staged, 'incomplete', array('alpha' => 'incomplete'), array('alpha: gave up')));
check('a file no scanner could finish is recorded, & is not an event', $findingRecorded === TRUE && count($ScanFindings) === 1 && $ScanTally['Incomplete'] === 1 && !file_exists(todayFile()) && $TestLog === array(), json_encode($TestLog));

newCommand();
eventFolder('p09-off');
resetScanRecord();
$ScanIdentifier = '20261116-090000-cccccccccccc';
$RecordEvents = FALSE;
$StubAnswers = array('quarantine' => array(TRUE, '20261116-101012-dddddddddddd', ''));
list ($findingRecorded, $findingSaid) = printed('recordScanFinding', array($staged, 'infected', array('alpha' => 'infected'), $elevenLines));
check('with the record switched off a finding is recorded, acted on & logged exactly as before, & no event is kept', $findingRecorded === TRUE && count($ScanFindings) === 1 && field(field($ScanFindings, 0), 'Outcome') === 'quarantined' && $ScanTally['Quarantined'] === 1 && !file_exists(todayFile()) && $TestLog === array('WARNING!!! A scan found '.$shownFound.' infected & quarantined it as 20261116-101012-dddddddddddd.'), json_encode($TestLog));
$RecordEvents = TRUE;


// Part 10. What a scan keeps of itself. Everything a scan does but keep its events is a stand-in.
$scanTarget = "/srv/www/a site\n";
$shownTarget = '/srv/www/a site?';
$targetFields = array('Path' => $shownTarget, 'PathEncoded' => base64_encode($scanTarget));
// Partial is in the tally from v0.0.4, & so are the two scans that set a scanner aside & the check of what the log is told.
$tallyKeys = array('Read', 'Clean', 'Partial', 'Infected', 'Suspicious', 'Incomplete', 'Quarantined', 'Folders', 'Links', 'Special', 'Elsewhere', 'ScannerRuns');
$scans = array(
  'a scan that read everything & found nothing' => array(TRUE, array('Read' => 5, 'Clean' => 5), 0, 'info'),
  'a scan that found something' => array(TRUE, array('Read' => 5, 'Clean' => 4, 'Infected' => 1), 1, 'low'),
  'a scan that found something suspicious' => array(TRUE, array('Read' => 5, 'Clean' => 4, 'Suspicious' => 1), 1, 'low'),
  'a scan that could not read everything' => array(TRUE, array('Read' => 5, 'Clean' => 3, 'Incomplete' => 2), 3, 'medium'),
  'a scan that did not reach its end' => array(FALSE, array('Read' => 2, 'Clean' => 2), 3, 'medium'),
  'a scan that set a scanner aside with one file left to judge' => array(TRUE, array('Read' => 5, 'Clean' => 4, 'Partial' => 1), 3, 'medium'),
  'a scan that set a scanner aside' => array(TRUE, array('Read' => 5, 'Clean' => 2, 'Partial' => 3), 3, 'medium'),
  'a scan that set a scanner aside & found something' => array(TRUE, array('Read' => 5, 'Partial' => 4, 'Infected' => 1), 1, 'low'));
$partNumber = 0;
foreach ($scans as $why => $scan) {
  $partNumber++;
  newCommand();
  eventFolder('p10-'.$partNumber);
  awayFromMidnight();
  $StubPrepare = array(TRUE, FALSE, '', FALSE);
  $StubWalk = array('Completed' => $scan[0], 'Tally' => $scan[1]);
  list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha', 'beta'), ''));
  $scanEvents = eventsKept();
  $began = field($scanEvents, 0);
  $ended = field($scanEvents, 1);
  check($why.' exits '.$scan[2].', & keeps two events, one as it begins & one as it ends', $scanStatus === $scan[2] && count($scanEvents) === 2 && field($began, 'Kind') === 'scan.started' && field($ended, 'Kind') === 'scan.finished', json_encode(array($scanStatus, count($scanEvents))));
  check('the first is info & says what is scanned & with what', field($began, 'Source') === 'scan' && field($began, 'Category') === 1 && field($began, 'Severity') === 'info' && field($began, 'Summary') === 'A scan of '.$shownTarget.' began with alpha & beta.' && field($began, 'Subject') === array_merge($targetFields, array('ScanId' => $ScanIdentifier)) && field($began, 'Detail') === array('Scanners' => array('alpha', 'beta'), 'Detached' => FALSE), json_encode($began));
  $expectedTally = array_merge(array_fill_keys($tallyKeys, 0), $scan[1]);
  check('the second is '.$scan[3].' & says how the scan ended', field($ended, 'Source') === 'scan' && field($ended, 'Category') === 1 && field($ended, 'Severity') === $scan[3] && field($ended, 'Summary') === 'A scan of '.$shownTarget.' ended with status '.$scan[2].'. It read '.$expectedTally['Read'].' file(s) & found '.$expectedTally['Infected'].' infected, '.$expectedTally['Suspicious'].' suspicious & '.$expectedTally['Incomplete'].' it could not read in full.'.($expectedTally['Partial'] > 0 ? ' Fewer scanners than were asked for judged '.$expectedTally['Partial'].' of them.' : '') && field($ended, 'Subject') === array_merge($targetFields, array('ScanId' => $ScanIdentifier)), json_encode($ended));
  check('the log is told how the scan ended in the same words, & of fewer scanners only where there were fewer', in_array('Op-Act: '.field($ended, 'Summary'), $TestLog, TRUE) && (strpos((string)field($ended, 'Summary'), 'Fewer scanners than were asked for') !== FALSE) === ($expectedTally['Partial'] > 0), json_encode($TestLog));
  check('& holds the status, the tally, why it stopped & where its report is', field($ended, 'Detail') === array('Status' => $scan[2], 'Tally' => $expectedTally, 'StopReason' => '', 'Report' => '/mnt/scratch/nowhere/Reports/Scan-stand-in.json'), json_encode(field($ended, 'Detail')));
  check('the scan was named as a scan is, & is not in the background', scanIdentifierIsValid($ScanIdentifier) === TRUE && $ScanIsDetached === FALSE);
  check('nothing was logged as a warning or an error', logged('WARNING!!!') === array() && logged('ERROR!!!') === array(), json_encode($TestLog)); }
check('the stand-ins for the kernel\'s removers were asked to remove what a scan staged & its request to stop, & nothing else', $StubCalls === array(array('saveScanState', 'running'), array('removeTreeWithoutFollowing', $ScanStageDir), array('removeTreeWithoutFollowing', $ScanScratchDir), array('saveScanState', 'finished'), array('removeFileWithoutFollowing', $ScanStopFile)), json_encode($StubCalls));

newCommand();
eventFolder('p10-long');
awayFromMidnight();
$longTarget = '/srv/'.str_repeat('a', 1500);
$cutTarget = substr($longTarget, 0, 1000).'...';
$StubPrepare = array(TRUE, FALSE, '', FALSE);
$StubWalk = array('Completed' => TRUE, 'Tally' => array('Read' => 1, 'Clean' => 1));
list ($scanStatus, $scanSaid) = printed('performScan', array($longTarget, array('alpha'), ''));
check('the log names a target of great length cut at 1000 bytes, where the scan began & where it ended. This check was added for v0.0.4', $scanStatus === 0 && count(preg_grep('/^Op-Act: A scan of '.preg_quote($cutTarget, '/').' began with alpha, as /', $TestLog)) === 1 && in_array('Op-Act: A scan of '.$cutTarget.' ended with status 0. It read 1 file(s) & found 0 infected, 0 suspicious & 0 it could not read in full.', $TestLog, TRUE) && count(preg_grep('/a{1001}/', $TestLog)) === 0, json_encode(array_map('strlen', $TestLog)));

newCommand();
eventFolder('p10-worker');
awayFromMidnight();
$StubWalk = array('Completed' => TRUE, 'Tally' => array('Read' => 1, 'Clean' => 1));
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), '20261116-111111-eeeeeeeeeeee'));
$scanEvents = eventsKept();
check('a scan in the background keeps the name it was started with, & says that it is one', $scanStatus === 0 && count($scanEvents) === 2 && field(field(field($scanEvents, 0), 'Subject'), 'ScanId') === '20261116-111111-eeeeeeeeeeee' && field(field($scanEvents, 0), 'Detail') === array('Scanners' => array('alpha'), 'Detached' => TRUE) && field(field($scanEvents, 0), 'Summary') === 'A scan of '.$shownTarget.' began with alpha.' && field(field(field($scanEvents, 1), 'Subject'), 'ScanId') === '20261116-111111-eeeeeeeeeeee', json_encode($scanEvents));

newCommand();
eventFolder('p10-failed');
awayFromMidnight();
$StubPrepare = array(FALSE, FALSE, 'The Scans folder could not be made.', FALSE);
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
$scanEvents = eventsKept();
check('a scan that could not start exits 2, raises error 50000 & keeps one event', $scanStatus === 2 && logged('ERROR!!! 50000') === array('ERROR!!! 50000, A scan could not start! The Scans folder could not be made.') && count($scanEvents) === 1, json_encode($TestLog));
check('the event is medium, & says what could not be scanned & why', field(field($scanEvents, 0), 'Source') === 'scan' && field(field($scanEvents, 0), 'Kind') === 'scan.failed' && field(field($scanEvents, 0), 'Category') === 1 && field(field($scanEvents, 0), 'Severity') === 'medium' && field(field($scanEvents, 0), 'Summary') === 'A scan of '.$shownTarget.' could not start. The Scans folder could not be made.' && field(field($scanEvents, 0), 'Subject') === $targetFields && field(field($scanEvents, 0), 'Detail') === array('Notice' => 'The Scans folder could not be made.', 'Detached' => FALSE), json_encode(field($scanEvents, 0)));
check('nothing was asked to be removed for a scan that did not start', $StubCalls === array(), json_encode($StubCalls));

newCommand();
eventFolder('p10-failed-worker');
awayFromMidnight();
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), '20261116-111111-ffffffffffff'));
check('a worker whose scan could not start says it was to run in the background', $scanStatus === 2 && count(eventsKept()) === 1 && field(lastEvent(), 'Summary') === 'A scan of '.$shownTarget.' could not start in the background. The Scans folder could not be made.' && field(lastEvent(), 'Detail') === array('Notice' => 'The Scans folder could not be made.', 'Detached' => TRUE), json_encode(lastEvent()));

newCommand();
eventFolder('p10-refused');
$StubPrepare = array(FALSE, FALSE, 'Another scan is running, or  --app-coverage --probe  is, & one of them runs at a time.', TRUE);
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
check('a scan refused because the lock is held is a warning that says what may hold it, & is not an event. This check was changed for v0.0.5', $scanStatus === 2 && $TestLog === array('WARNING!!! A scan of '.$shownTarget.' was refused, because another scan is running, or  --app-coverage --probe  is.') && strpos($scanSaid, 'The scan could not start. Another scan is running, or  --app-coverage --probe  is, & one of them runs at a time.') !== FALSE && !file_exists(todayFile()), json_encode($TestLog));

newCommand();
eventFolder('p10-direct');
awayFromMidnight();
check('the event of a scan that could not start is kept by one function, which says whether it kept it', noteScanFailure($scanTarget, "The worker did not take its job.\nA forged line.", TRUE) === TRUE && field(lastEvent(), 'Summary') === 'A scan of '.$shownTarget.' could not start in the background. The worker did not take its job.?A forged line.' && field(lastEvent(), 'Detail') === array('Notice' => 'The worker did not take its job.?A forged line.', 'Detached' => TRUE), json_encode(lastEvent()));

newCommand();
eventFolder('p10-off');
$RecordEvents = FALSE;
$StubPrepare = array(TRUE, FALSE, '', FALSE);
$StubWalk = array('Completed' => TRUE, 'Tally' => array('Read' => 5, 'Clean' => 4, 'Infected' => 1));
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
check('with the record switched off a scan exits as it would have, & keeps no event', $scanStatus === 1 && !file_exists(todayFile()) && logged('WARNING!!!') === array() && logged('ERROR!!!') === array(), json_encode($TestLog));
$RecordEvents = TRUE;

newCommand();
makeFolder(scratchPath('p10-unable'), 0775);
$EventLoc = scratchPath('p10-unable/Events');
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
check('with a record that cannot be kept a scan exits as it would have, & warns once', $scanStatus === 1 && count(logged('WARNING!!!')) === 1 && strpos(field(logged('WARNING!!!'), 0), 'because the Event Core is unable.') !== FALSE && logged('ERROR!!!') === array(), json_encode($TestLog));


// Part 10d. After v0.0.6. A scan folder that will not go is said, & said as a warning.
newCommand();
eventFolder('p10d');
awayFromMidnight();
$StubPrepare = array(TRUE, FALSE, '', FALSE);
$StubWalk = array('Completed' => TRUE, 'Tally' => array('Read' => 1, 'Clean' => 1));
$StubRemovalFails = TRUE;
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
$StubRemovalFails = FALSE;
check('what a scan staged & could not take away again is said as a warning, & the scan ends as it would have', $scanStatus === 0 && logged('WARNING!!! What a scan read into') === array('WARNING!!! What a scan read into '.$ScanStageDir.' could not be removed. It would not go.'), json_encode($TestLog));


// Part 10b. What a scan keeps of a scanner it set aside. The file a scanner is handed to learn whether it is working is a stand-in.
// Every check in this part was added for v0.0.4.
$scanName = '20261118-090000-cccccccccccc';
$asideReason = 'It left 3 file(s) in a row unfinished, & then could not judge a file of this application\'s own.';
$asides = array(
  'a scanner set aside while another is left' => array(array('scancore', 'clamav'), array(TRUE, FALSE, 'incomplete'), 'medium', 'The clamav scanner is not working & was set aside by a scan, which goes on without it.', array('scancore'), 'WARNING!!! The clamav scanner is not working & was set aside by the scan '.$scanName.', which goes on without it. '.$asideReason),
  'a scanner set aside with no other left' => array(array('clamav'), array(TRUE, FALSE, ''), 'high', 'The clamav scanner is not working & no other was running, so the scan was stopped.', array(), 'ERROR!!! 50006, The clamav scanner is not working & no other was running, so the scan '.$scanName.' was stopped! '.$asideReason));
$partNumber = 0;
foreach ($asides as $why => $aside) {
  $partNumber++;
  newCommand();
  eventFolder('p10b-'.$partNumber);
  awayFromMidnight();
  resetScanRecord();
  $ScanIdentifier = $scanName;
  $ScanScannerNames = $aside[0];
  $StubProbe = $aside[1];
  $answers = array(noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE));
  $kept = lastEvent();
  check($why.' is one event, of the kind & the severity ABOUT_EVENTS.txt gives it', $answers === array(array(TRUE, TRUE), array(TRUE, TRUE), array(TRUE, FALSE)) && count(eventsKept()) === 1 && field($kept, 'Source') === 'scan' && field($kept, 'Kind') === 'scanner.setaside' && field($kept, 'Category') === 1 && field($kept, 'Severity') === $aside[2], json_encode(array($answers, field($kept, 'Kind'), field($kept, 'Severity'))));
  check('its summary says what was done & why, & the log was told once', field($kept, 'Summary') === $aside[3].' '.$asideReason && $TestLog === array($aside[5]), json_encode(array(field($kept, 'Summary'), $TestLog)));
  check('its subject names the scanner & the scan', field($kept, 'Subject') === array('Scanner' => 'clamav', 'ScanId' => $scanName), json_encode(field($kept, 'Subject')));
  check('its detail says how many files it left unfinished, what it said of the file it was handed, & which scanners were left', field($kept, 'Detail') === array('Unfinished' => 3, 'ProbeVerdict' => $aside[1][2], 'ScannersLeft' => $aside[4]), json_encode(field($kept, 'Detail')));
  check('the scanner was handed the file once', $StubCalls === array(array('probeScanner', 'clamav')), json_encode($StubCalls));
  check('the scan is stopped only where no scanner is left, & its report is told either way', ($ScanStopReason !== '') === ($aside[4] === array()) && $ScanScannersSetAside === array('clamav' => $asideReason) && $ScanNotes === array('The clamav scanner was set aside. '.$asideReason), $ScanStopReason); }

newCommand();
eventFolder('p10b-judged');
resetScanRecord();
$ScanIdentifier = $scanName;
$ScanScannerNames = array('scancore', 'clamav');
$StubProbe = array(TRUE, TRUE, 'clean');
$answers = array(noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE));
check('a scanner that judged the file it was handed is not an event, & nothing is said of it', $answers === array_fill(0, 3, array(TRUE, TRUE)) && !file_exists(todayFile()) && $TestLog === array() && $ScanScannersSetAside === array() && $ScanNotes === array() && $StubCalls === array(array('probeScanner', 'clamav')), json_encode($TestLog));

newCommand();
eventFolder('p10b-unmade');
resetScanRecord();
$ScanIdentifier = $scanName;
$ScanScannerNames = array('scancore', 'clamav');
$StubProbe = array(FALSE, FALSE, '');
$answers = array(noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE));
check('a file that could not be made is a warning, & is not an event', $answers === array_fill(0, 3, array(TRUE, TRUE)) && !file_exists(todayFile()) && $ScanScannersSetAside === array() && $TestLog === array('WARNING!!! The clamav scanner left 3 file(s) in a row unfinished, & the scan '.$scanName.' could not make the file it would have handed it to learn whether it is working. The scanner is still run.'), json_encode($TestLog));

newCommand();
eventFolder('p10b-off');
resetScanRecord();
$ScanIdentifier = $scanName;
$ScanScannerNames = array('scancore', 'clamav');
$StubProbe = array(TRUE, FALSE, 'incomplete');
$RecordEvents = FALSE;
$answers = array(noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE));
check('with the record switched off a scanner is set aside & warned of exactly as before, & no event is kept', $answers === array(array(TRUE, TRUE), array(TRUE, TRUE), array(TRUE, FALSE)) && $ScanScannersSetAside === array('clamav' => $asideReason) && !file_exists(todayFile()) && $TestLog === array('WARNING!!! The clamav scanner is not working & was set aside by the scan '.$scanName.', which goes on without it. '.$asideReason), json_encode($TestLog));
$RecordEvents = TRUE;

newCommand();
eventFolder('p10b-stopping');
resetScanRecord();
$ScanIdentifier = $scanName;
$ScanScannerNames = array('scancore', 'clamav');
$StubProbe = array(TRUE, FALSE, 'incomplete');
$StubStop = TRUE;
$answers = array(noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE));
check('a scan that was asked to stop hands a scanner nothing, so there is nothing to keep', $answers === array_fill(0, 3, array(TRUE, TRUE)) && $StubCalls === array() && !file_exists(todayFile()) && $TestLog === array() && $ScanScannersSetAside === array(), json_encode(array($answers, $StubCalls, $TestLog)));
$StubStop = FALSE;

newCommand();
eventFolder('p10b-stopped-meanwhile');
resetScanRecord();
$ScanIdentifier = $scanName;
$ScanScannerNames = array('clamav');
$StubProbe = array(TRUE, FALSE, '');
$StubStopsDuringProbe = TRUE;
$answers = array(noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE), noteScannerHealth('clamav', 'incomplete', TRUE));
check('a scanner that could not judge the file while the scan was being stopped is no event & no error, though it was the only one', $answers === array_fill(0, 3, array(TRUE, TRUE)) && $StubCalls === array(array('probeScanner', 'clamav')) && !file_exists(todayFile()) && $TestLog === array() && $ScanScannersSetAside === array() && $ScanStopReason === '' && $ScanNotes === array(), json_encode(array($answers, $StubCalls, $TestLog)));
$StubStop = $StubStopsDuringProbe = FALSE;


// Part 10c. What a scan keeps of which parts were watching as it began. What says which were is a stand-in, & Documentation/Build/Tests/test_hrprotect_coverage-cli.php runs the real one.
// Every check in this part was added for v0.0.5.
$partRows = array(
  array('Part' => 'Alpha', 'Kind' => 'scanner', 'Category' => 1, 'State' => 'ready', 'Version' => '1.0', 'Note' => 'It is the default scanner.'),
  array('Part' => 'ClamAV', 'Kind' => 'pipeline', 'Category' => 1, 'State' => 'detached', 'Version' => '', 'Note' => 'It is not installed.'),
  array('Part' => 'Event Core', 'Kind' => 'core', 'Category' => 4, 'State' => 'unable', 'Version' => '0.0.3', 'Note' => 'It cannot.'));
$noScanner = 'No scanner is ready for a scan that names none. --Default Virus Scanner-- in config.php is clamv.';
$notWatching = 'Not every part of HRProtect was watching as this scan began.';
$seeEachPart = 'Run  --app-coverage  to see each part.';
$RecordEvents = TRUE;
$StubPrepare = array(TRUE, FALSE, '', FALSE);
$StubWalk = array('Completed' => TRUE, 'Tally' => array('Read' => 2, 'Clean' => 2));

newCommand();
eventFolder('p10c-whole');
awayFromMidnight();
$StubCoverage = array(TRUE, TRUE, array($partRows[0]), array(), FALSE);
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
check('a scan asks which parts are watching once, & asks for nothing to be tried', $scanStatus === 0 && $CoverageAsked === array(FALSE), json_encode($CoverageAsked));
check('it keeps the answer for its report', $ScanCoverage === array('Whole' => TRUE, 'Parts' => array($partRows[0]), 'Notes' => array()), json_encode($ScanCoverage));
check('coverage that is whole is no note & no warning', $ScanNotes === array() && logged('WARNING!!!') === array() && logged('ERROR!!!') === array(), json_encode(array($ScanNotes, $TestLog)));

newCommand();
eventFolder('p10c-not-whole');
awayFromMidnight();
$StubCoverage = array(TRUE, FALSE, array('first' => $partRows[0], 'second' => $partRows[1], 'third' => $partRows[2]), array('said' => $noScanner, 12), FALSE);
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
$scanEvents = eventsKept();
check('a scan that began with coverage not whole exits as it would have', $scanStatus === 0 && count($scanEvents) === 2 && field(field(field($scanEvents, 1), 'Detail'), 'Status') === 0, json_encode($scanStatus));
check('it says so in one note, which names each part that was not watching & what else was said', $ScanNotes === array($notWatching.' ClamAV is detached, Event Core is unable. '.$noScanner.' 12 '.$seeEachPart), json_encode($ScanNotes));
check('what it keeps for its report is a list of rows & a list of text, whatever it was handed', $ScanCoverage === array('Whole' => FALSE, 'Parts' => $partRows, 'Notes' => array($noScanner, '12')), json_encode($ScanCoverage));
check('that is no warning of the scan\'s own, because whatever is not watching said so itself', logged('WARNING!!!') === array() && logged('ERROR!!!') === array(), json_encode($TestLog));

newCommand();
eventFolder('p10c-part-only');
awayFromMidnight();
$StubCoverage = array(TRUE, FALSE, array($partRows[0], $partRows[1]), array(), FALSE);
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
check('where only a part was named the note holds only that', $ScanNotes === array($notWatching.' ClamAV is detached. '.$seeEachPart), json_encode($ScanNotes));
$StubCoverage = array(TRUE, FALSE, array($partRows[0]), array($noScanner), FALSE);
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
check('where only something else was said the note holds only that', $ScanNotes === array($notWatching.' '.$noScanner.' '.$seeEachPart), json_encode($ScanNotes));
$StubCoverage = array(TRUE, FALSE, array($partRows[0]), array(), FALSE);
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
check('& where neither was, it still says coverage was not whole', $ScanNotes === array($notWatching.' '.$seeEachPart), json_encode($ScanNotes));
$StubCoverage = array(TRUE, 'whole', array($partRows[0]), array(), FALSE);
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
check('coverage is whole only where that is TRUE', $ScanCoverage['Whole'] === FALSE && count($ScanNotes) === 1, json_encode($ScanCoverage));

newCommand();
eventFolder('p10c-not-gathered');
awayFromMidnight();
$StubCoverage = array(FALSE, FALSE, array(), array('The Pipeline Core is not loaded, so no pipeline can be run.'), FALSE);
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
check('a scan that could not learn which parts were watching goes on, & warns once by its own name', $scanStatus === 0 && count(eventsKept()) === 2 && logged('WARNING!!!') === array('WARNING!!! The scan '.$ScanIdentifier.' could not say what was watching when it began, so its report does not. The Pipeline Core is not loaded, so no pipeline can be run.') && logged('ERROR!!!') === array(), json_encode($TestLog));
check('its report holds no parts & the reason, & it adds no note', $ScanCoverage === array('Whole' => FALSE, 'Parts' => array(), 'Notes' => array('The Pipeline Core is not loaded, so no pipeline can be run.')) && $ScanNotes === array(), json_encode(array($ScanCoverage, $ScanNotes)));
foreach (array(array('yes', TRUE), array(1, TRUE), array(NULL, TRUE), array(FALSE, TRUE)) as $answer) {
  newCommand();
  eventFolder('p10c-not-gathered');
  $StubCoverage = array($answer[0], $answer[1], array($partRows[0]), array('It said why.'), FALSE);
  list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
  check('the parts were listed only where that is TRUE, & coverage is not whole where they were not: '.json_encode($answer[0]), $scanStatus === 0 && count(logged('WARNING!!!')) === 1 && strpos(field(logged('WARNING!!!'), 0), 'could not say what was watching when it began, so its report does not. It said why.') !== FALSE && $ScanCoverage['Whole'] === FALSE && $ScanNotes === array(), json_encode(array($TestLog, $ScanCoverage))); }

newCommand();
eventFolder('p10c-refused');
$StubPrepare = array(FALSE, FALSE, 'The Scans folder could not be made.', FALSE);
$StubCoverage = array(TRUE, FALSE, $partRows, array(), FALSE);
list ($scanStatus, $scanSaid) = printed('performScan', array($scanTarget, array('alpha'), ''));
check('a scan that could not start asks nothing of which parts are watching', $scanStatus === 2 && $CoverageAsked === array() && $ScanCoverage === array('Whole' => FALSE, 'Parts' => array(), 'Notes' => array()), json_encode(array($CoverageAsked, $ScanCoverage)));
$StubPrepare = array(TRUE, FALSE, '', FALSE);
$StubCoverage = array(TRUE, TRUE, array(), array(), FALSE);


// Part 11. What the quarantine keeps. The Quarantine pipeline is a stand-in.
$backPath = "/srv/www/back\n.bin";
newCommand();
eventFolder('p11-restore');
awayFromMidnight();
$StubAnswers = array('restore' => array(TRUE, $backPath, 'It went back as root\'s, because its owner has no name here.'));
list ($restoreStatus, $restoreSaid) = printed('runRestoreCommand', array('20261116-101010-aaaaaaaaaaaa', ''));
check('a file that was put back is one event, of medium severity, from the quarantine', $restoreStatus === 0 && count(eventsKept()) === 1 && field(lastEvent(), 'Source') === 'quarantine' && field(lastEvent(), 'Kind') === 'quarantine.restored' && field(lastEvent(), 'Category') === 1 && field(lastEvent(), 'Severity') === 'medium', json_encode(lastEvent()));
check('it says where the file went, twice, which file it was & what the administrator was told', field(lastEvent(), 'Summary') === 'The quarantined file 20261116-101010-aaaaaaaaaaaa was put back at /srv/www/back?.bin.' && field(lastEvent(), 'Subject') === array('Path' => '/srv/www/back?.bin', 'PathEncoded' => base64_encode($backPath), 'QuarantineId' => '20261116-101010-aaaaaaaaaaaa') && field(lastEvent(), 'Detail') === array('Notice' => 'It went back as root\'s, because its owner has no name here.'), json_encode(lastEvent()));
check('putting a file back is still logged as a warning', count(logged('WARNING!!! The quarantined file 20261116-101010-aaaaaaaaaaaa was put back at')) === 1, json_encode($TestLog));

newCommand();
eventFolder('p11-not-restored');
$StubAnswers = array('restore' => array(FALSE, '', 'A file of that name is already there.'));
list ($restoreStatus, $restoreSaid) = printed('runRestoreCommand', array('20261116-101010-aaaaaaaaaaaa', ''));
check('a file that was not put back is not an event', $restoreStatus === 1 && !file_exists(todayFile()) && $TestLog === array(), json_encode($TestLog));

newCommand();
eventFolder('p11-purge');
awayFromMidnight();
$StubConfirms = TRUE;
$StubAnswers = array('read' => array(TRUE, array('OriginalPath' => '/srv/www/gone?.bin', 'OriginalPathBytes' => "/srv/www/gone\n.bin", 'OriginalPathEncoded' => base64_encode("/srv/www/gone\n.bin")), ''), 'purge' => array(TRUE, '', ''));
list ($purgeStatus, $purgeSaid) = printed('runPurgeCommand', array('20261116-101010-aaaaaaaaaaaa', TRUE));
check('a file removed for good is one event, of low severity, from the quarantine', $purgeStatus === 0 && count(eventsKept()) === 1 && field(lastEvent(), 'Source') === 'quarantine' && field(lastEvent(), 'Kind') === 'quarantine.purged' && field(lastEvent(), 'Category') === 1 && field(lastEvent(), 'Severity') === 'low', json_encode(lastEvent()));
check('it says which file it was & where it came from, twice', field(lastEvent(), 'Summary') === 'The quarantined file 20261116-101010-aaaaaaaaaaaa, which was /srv/www/gone?.bin, was removed for good.' && field(lastEvent(), 'Subject') === array('Path' => '/srv/www/gone?.bin', 'PathEncoded' => base64_encode("/srv/www/gone\n.bin"), 'QuarantineId' => '20261116-101010-aaaaaaaaaaaa') && field(lastEvent(), 'Detail') === array(), json_encode(lastEvent()));
check('the stand-in was asked to read the record & then to purge, & nothing else', $StubCalls === array(array('quarantine pipeline', 'read'), array('quarantine pipeline', 'purge')), json_encode($StubCalls));

newCommand();
eventFolder('p11-purge-bare');
awayFromMidnight();
$StubAnswers = array('read' => array(FALSE, array(), 'Its record could not be read.'), 'purge' => array(TRUE, '', ''));
list ($purgeStatus, $purgeSaid) = printed('runPurgeCommand', array('20261116-101010-aaaaaaaaaaaa', TRUE));
check('a file whose record could not be read is still an event, named by its identifier alone', $purgeStatus === 0 && field(lastEvent(), 'Kind') === 'quarantine.purged' && field(lastEvent(), 'Subject') === array('QuarantineId' => '20261116-101010-aaaaaaaaaaaa') && field(lastEvent(), 'Summary') === 'The quarantined file 20261116-101010-aaaaaaaaaaaa, which was the file kept as 20261116-101010-aaaaaaaaaaaa, was removed for good.', json_encode(lastEvent()));

newCommand();
eventFolder('p11-purge-pathless');
awayFromMidnight();
$StubAnswers = array('read' => array(TRUE, array('OriginalPath' => '/srv/www/old.bin'), ''), 'purge' => array(TRUE, '', ''));
list ($purgeStatus, $purgeSaid) = printed('runPurgeCommand', array('20261116-101010-aaaaaaaaaaaa', TRUE));
check('a file whose record was read & does not hold the bytes of its path is still an event, named by its identifier alone', $purgeStatus === 0 && field(lastEvent(), 'Kind') === 'quarantine.purged' && field(lastEvent(), 'Subject') === array('QuarantineId' => '20261116-101010-aaaaaaaaaaaa') && field(lastEvent(), 'Summary') === 'The quarantined file 20261116-101010-aaaaaaaaaaaa, which was /srv/www/old.bin, was removed for good.', json_encode(lastEvent()));

newCommand();
eventFolder('p11-not-purged');
$StubConfirms = FALSE;
$StubAnswers = array('read' => array(TRUE, array('OriginalPath' => '/srv/www/stays.bin', 'OriginalPathBytes' => '/srv/www/stays.bin', 'OriginalPathEncoded' => base64_encode('/srv/www/stays.bin')), ''), 'purge' => array(TRUE, '', ''));
list ($purgeStatus, $purgeSaid) = printed('runPurgeCommand', array('20261116-101010-aaaaaaaaaaaa', FALSE));
check('a file the administrator did not confirm is not removed, & is not an event', $purgeStatus === 1 && $StubCalls === array(array('quarantine pipeline', 'read')) && !file_exists(todayFile()) && $TestLog === array(), json_encode($StubCalls));
$StubConfirms = TRUE;


// Part 11b. After v0.0.6. What -v says of the scanner a scan uses where none is named, of what is done with a file, & of a folder that is none.
// The function is lifted into a namespace for the first of these, so that the Pipeline Core can be there for one check & not for the next.
standInFor('hooked', array('function_exists', 'scannerIsInstalled', 'scannerShortfall'));
liftFunctionsInto('hooked', $entryFile, array('applicationVersionReport'), array());
newCommand();
eventFolder('p11b');
$scannerRows = $scannersAsked = $shortfallsAsked = array();
foreach (array('all' => array('all', TRUE, FALSE, ''), 'installed' => array(' Alpha ', TRUE, TRUE, ''), 'not installed' => array('beta', TRUE, FALSE, ''), 'not offered' => array(' Beta ', TRUE, FALSE, 'the Engine said why'), 'no Pipeline Core' => array('alpha', FALSE, TRUE, '')) as $why => $case) {
  $DefaultVirusScanner = $case[0];
  setHooks(array(
    'function_exists' => function ($arguments, $count) use ($case) { return ($arguments[0] === 'scannerIsInstalled') ? answer($case[1]) : NULL; },
    'scannerIsInstalled' => function ($arguments, $count) use ($case, $why, &$scannersAsked) { $scannersAsked[$why] = $arguments[0]; return answer($case[2]); },
    'scannerShortfall' => function ($arguments, $count) use ($case, $why, &$shortfallsAsked) { $shortfallsAsked[$why] = $arguments[0]; return answer($case[3]); }));
  $scannerRows[$why] = hookedRow('Default scanner'); }
setHooks(array());
$DefaultVirusScanner = 'all';
$notInstalled = '. Run --setup --check-depends, or change --Default Virus Scanner--';
check('-v says every scanner is the default without asking whether one is installed', $scannerRows['all'] === array('Label' => 'Default scanner', 'Text' => 'OK, all', 'Failed' => FALSE) && !isset($scannersAsked['all']), json_encode(array($scannerRows['all'], $scannersAsked)));
check('a default that is installed is OK, by its name in small letters', $scannerRows['installed'] === array('Label' => 'Default scanner', 'Text' => 'OK, alpha', 'Failed' => FALSE) && field($scannersAsked, 'installed') === 'alpha', json_encode(array($scannerRows['installed'], $scannersAsked)));
check('a default that is not installed is a failure, & -v says what to run', $scannerRows['not installed'] === array('Label' => 'Default scanner', 'Text' => 'NOT INSTALLED, beta'.$notInstalled, 'Failed' => TRUE), json_encode($scannerRows['not installed']));
check('so is any default but every scanner where the Pipeline Core is not loaded, & nothing is asked of it', $scannerRows['no Pipeline Core'] === array('Label' => 'Default scanner', 'Text' => 'NOT INSTALLED, alpha'.$notInstalled, 'Failed' => TRUE) && !isset($scannersAsked['no Pipeline Core']), json_encode(array($scannerRows['no Pipeline Core'], $scannersAsked)));
// From v0.0.9. A default the Engine does not offer for want of an approval is installed, so -v says it is not offered & why, as scannerShortfall() hands it the reason.
check('a default that is installed & is not offered is a failure, & -v says why & what to run', $scannerRows['not offered'] === array('Label' => 'Default scanner', 'Text' => 'NOT OFFERED, beta, because the Engine said why'.$notInstalled, 'Failed' => TRUE), json_encode($scannerRows['not offered']));
check('why a default cannot be run is asked only of one that cannot, by its name in small letters', $shortfallsAsked === array('not installed' => 'beta', 'not offered' => 'beta', 'no Pipeline Core' => 'alpha'), json_encode($shortfallsAsked));
$actionRows = array();
foreach (array('as shipped' => array('quarantine', 'report'), 'the other way, in other letters' => array(' Report ', 'QUARANTINE'), 'no action' => array('delete', '')) as $why => $actions) {
  $InfectedFileAction = $actions[0];
  $SuspiciousFileAction = $actions[1];
  $actionRows[$why] = array(reportRow('Infected files'), reportRow('Suspicious files')); }
$InfectedFileAction = 'quarantine';
$SuspiciousFileAction = 'report';
$quarantinedRow = array('Text' => 'QUARANTINED', 'Failed' => FALSE);
$reportedRow = array('Text' => 'REPORTED & left where they are', 'Failed' => FALSE);
$notValidRow = array('Text' => 'NOT VALID in config.php, so each is reported & left where it is', 'Failed' => TRUE);
check('-v says what is done with an infected file & with a suspicious one', $actionRows['as shipped'] === array(array('Label' => 'Infected files') + $quarantinedRow, array('Label' => 'Suspicious files') + $reportedRow), json_encode($actionRows['as shipped']));
check('each is read in any letters & with space about it', $actionRows['the other way, in other letters'] === array(array('Label' => 'Infected files') + $reportedRow, array('Label' => 'Suspicious files') + $quarantinedRow), json_encode($actionRows['the other way, in other letters']));
check('a word that is no action, or none at all, is a failure, & -v says each file is reported', $actionRows['no action'] === array(array('Label' => 'Infected files') + $notValidRow, array('Label' => 'Suspicious files') + $notValidRow), json_encode($actionRows['no action']));
$keptReportLoc = $ReportLoc;
$ReportLoc = writeScratchFile(scratchPath('p11b/Reports'), 'A file where a folder should be.', 0600);
check('a file that is root\'s alone where a folder should be is a failure', reportRow('Reports') === array('Label' => 'Reports', 'Text' => 'OPEN TO ANOTHER ACCOUNT at '.$ReportLoc.', run -fp as root', 'Failed' => TRUE), json_encode(reportRow('Reports')));
$ReportLoc = $keptReportLoc;
// From v0.0.7. What -v says of the scan on a schedule, which it asks as --app-coverage asks.
newCommand();
eventFolder('p11b-schedule');
$ScheduleAsked = 0;
$scheduleReport = applicationVersionReport();
$scheduleRows = array_values(array_filter(field(field($scheduleReport, 'SectionsAfterDependencies'), 'Protection'), function ($row) { return field($row, 'Label') === 'Scheduled scan'; }));
check('-v asks where the schedule stands once, & says a schedule with no path set is switched off, which is no failure', $ScheduleAsked === 1 && $scheduleRows === array(array('Label' => 'Scheduled scan', 'Text' => 'SWITCHED OFF, so nothing is scanned on a schedule', 'Failed' => FALSE)), json_encode($scheduleRows));
check('it lists it with what is switched off, by the setting that switches it on', in_array(array('Scan on a schedule', 'Scheduled Scan Paths'), field($scheduleReport, 'SwitchedOff'), TRUE) && count(field($scheduleReport, 'SwitchedOff')) === 1, json_encode(field($scheduleReport, 'SwitchedOff')));
$labels = array(); foreach (field(field($scheduleReport, 'SectionsAfterDependencies'), 'Protection') as $row) $labels[] = field($row, 'Label');
check('its row stands below what is done with a file, & the row of the check on a schedule below it & above the folders', $labels === array('Default scanner', 'Infected files', 'Suspicious files', 'Scheduled scan', 'Scheduled check', 'Quarantine', 'Reports', 'Events'), json_encode($labels));
$StubSchedule['State'] = 'ready'; $StubSchedule['Note'] = 'It scans 2 path(s). systemd runs it next on Fri 2026-11-20 00:03:12 EST.';
$readyReport = applicationVersionReport();
check('a schedule that is ready is OK, with what its row says, & is not listed as switched off', reportRow('Scheduled scan') === array('Label' => 'Scheduled scan', 'Text' => 'OK. It scans 2 path(s). systemd runs it next on Fri 2026-11-20 00:03:12 EST.', 'Failed' => FALSE) && field($readyReport, 'SwitchedOff') === array(), json_encode(reportRow('Scheduled scan')));
foreach (array('detached' => 'Its timer is not installed.  sudo php protectCore.php --setup --install-service  writes it.', 'unable' => 'Its timer is written & not enabled.  sudo systemctl enable --now hrprotect-scan.timer  enables it.', 'refused' => 'It was refused.') as $state => $note) {
  $StubSchedule['State'] = $state; $StubSchedule['Note'] = $note;
  $notWatchingReport = applicationVersionReport();
  check('a schedule that is '.$state.' is a failure, & -v says it is not watching & what its row says', reportRow('Scheduled scan') === array('Label' => 'Scheduled scan', 'Text' => 'NOT WATCHING, '.$state.'. '.$note, 'Failed' => TRUE) && field($notWatchingReport, 'SwitchedOff') === array(), json_encode(reportRow('Scheduled scan'))); }
$StubSchedule = array('Part' => 'Scheduled scan', 'Kind' => 'timer', 'Category' => 1, 'State' => 'off', 'Version' => '', 'Note' => 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled.');
check('the function lifted into a namespace says the same of it', hookedRow('Scheduled scan') === array('Label' => 'Scheduled scan', 'Text' => 'SWITCHED OFF, so nothing is scanned on a schedule', 'Failed' => FALSE));
// From v0.0.8. What -v says of the check of coverage on a schedule, which it asks the same way. Its timer is its switch, so no setting is named for it.
newCommand();
$CheckAsked = 0;
$checkReport = applicationVersionReport();
check('-v asks where the check stands once, & says a check nobody enabled is switched off, with what its row says switches it on, which is no failure', $CheckAsked === 1 && reportRow('Scheduled check') === array('Label' => 'Scheduled check', 'Text' => 'SWITCHED OFF. Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it.', 'Failed' => FALSE), json_encode(reportRow('Scheduled check')));
check('it is not listed with what a setting switches off, because no setting switches it on', field($checkReport, 'SwitchedOff') === array(array('Scan on a schedule', 'Scheduled Scan Paths')), json_encode(field($checkReport, 'SwitchedOff')));
$StubCheck['State'] = 'ready'; $StubCheck['Note'] = 'It looks at every part without being asked. systemd runs it next on Thu 2026-12-03 21:00:00 UTC.';
check('a check that is ready is OK, with what its row says', reportRow('Scheduled check') === array('Label' => 'Scheduled check', 'Text' => 'OK. It looks at every part without being asked. systemd runs it next on Thu 2026-12-03 21:00:00 UTC.', 'Failed' => FALSE), json_encode(reportRow('Scheduled check')));
foreach (array('unable' => 'Its timer is enabled & is not running.  sudo systemctl start hrprotect-coverage.timer  starts it.', 'detached' => 'It is not installed.', 'refused' => 'It was refused.') as $state => $note) {
  $StubCheck['State'] = $state; $StubCheck['Note'] = $note;
  check('a check that is '.$state.' is a failure, & -v says it is not watching & what its row says', reportRow('Scheduled check') === array('Label' => 'Scheduled check', 'Text' => 'NOT WATCHING, '.$state.'. '.$note, 'Failed' => TRUE), json_encode(reportRow('Scheduled check'))); }
$StubCheck = array('Part' => 'Scheduled check', 'Kind' => 'timer', 'Category' => 4, 'State' => 'off', 'Version' => '', 'Note' => 'Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it.');
check('the function lifted into a namespace says the same of it', hookedRow('Scheduled check') === array('Label' => 'Scheduled check', 'Text' => 'SWITCHED OFF. Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it.', 'Failed' => FALSE));


// Part 11c. After v0.0.6. What --app-restore & --app-purge say & log, to the letter. The Quarantine pipeline is a stand-in.
$keptId = '20261116-101010-aaaaaaaaaaaa';
$longPath = '/srv/www/'.str_repeat('p', 1200);
$longNotice = str_repeat('It went back with a notice. ', 50);
newCommand();
eventFolder('p11c-restore-long');
awayFromMidnight();
$StubAnswers = array('restore' => array(TRUE, $longPath, $longNotice));
list ($restoreStatus, $restoreSaid) = printed('runRestoreCommand', array($keptId.'/', ''));
check('an identifier typed with a slash is asked for without it', $restoreStatus === 0 && $StubFacts === array(array('Id' => $keptId, 'Folder' => '')), json_encode($StubFacts));
check('where a file went & what was said of it are each printed cut at 1000 bytes', $restoreSaid === PHP_EOL.'Put back at '.cut($longPath).PHP_EOL.PHP_EOL.cut($longNotice).PHP_EOL.PHP_EOL, $restoreSaid);
check('& each is cut in the warning', logged('WARNING!!! The quarantined file') === array('WARNING!!! The quarantined file '.$keptId.' was put back at '.cut($longPath).'. '.cut($longNotice)), json_encode($TestLog));
newCommand();
eventFolder('p11c-restore-plain');
awayFromMidnight();
$StubAnswers = array('restore' => array(TRUE, '/srv/www/plain.bin', ''));
list ($restoreStatus, $restoreSaid) = printed('runRestoreCommand', array($keptId, ''));
check('a file put back with nothing said of it is printed & logged with nothing after where it went', $restoreStatus === 0 && $restoreSaid === PHP_EOL.'Put back at /srv/www/plain.bin'.PHP_EOL.PHP_EOL && logged('WARNING!!! The quarantined file') === array('WARNING!!! The quarantined file '.$keptId.' was put back at /srv/www/plain.bin.'), $restoreSaid.json_encode($TestLog));
newCommand();
eventFolder('p11c-not-restored');
$StubAnswers = array('restore' => array(FALSE, '', $longNotice));
list ($restoreStatus, $restoreSaid) = printed('runRestoreCommand', array($keptId, ''));
check('why a file was not put back is printed cut at 1000 bytes', $restoreStatus === 1 && $restoreSaid === PHP_EOL.cut($longNotice).PHP_EOL.PHP_EOL, $restoreSaid);
newCommand();
eventFolder('p11c-restore-refused');
$StubAnswers = array('restore' => array(TRUE, '/srv/www/never.bin', ''));
list ($restoreStatus, $restoreSaid) = printed('runRestoreCommand', array('', ''));
check('--app-restore with no identifier says how it is typed, exits 2 & asks the pipeline nothing', $restoreStatus === 2 && $restoreSaid === PHP_EOL.'Name the quarantined file to put back.'.PHP_EOL.PHP_EOL.'  php protectCore.php --app-restore ID [FOLDER]'.PHP_EOL.PHP_EOL && $StubCalls === array(), $restoreSaid);
$notFolder = writeScratchFile(scratchPath('p11c-restore-refused/a-file'), 'A file, & no folder.', 0600);
list ($restoreStatus, $restoreSaid) = printed('runRestoreCommand', array($keptId, $notFolder));
check('a file named as the folder to put it back in is refused with status 2, & the pipeline is asked nothing', $restoreStatus === 2 && $restoreSaid === PHP_EOL.$notFolder.' is not a folder.'.PHP_EOL.PHP_EOL && $StubCalls === array(), $restoreSaid);
$longFolder = scratchPath('p11c-restore-refused/'.implode('/', array_fill(0, 6, str_repeat('f', 200))));
list ($restoreStatus, $restoreSaid) = printed('runRestoreCommand', array($keptId, $longFolder));
check('a folder that is not there is refused by a name cut at 1000 bytes', $restoreStatus === 2 && strlen($longFolder) > 1000 && $restoreSaid === PHP_EOL.cut($longFolder).' is not a folder.'.PHP_EOL.PHP_EOL && $StubCalls === array(), $restoreSaid);

newCommand();
eventFolder('p11c-purge');
awayFromMidnight();
$StubConfirms = TRUE;
$StubAnswers = array('read' => array(TRUE, array('OriginalPath' => '/srv/www/gone.bin', 'OriginalPathBytes' => '/srv/www/gone.bin', 'OriginalPathEncoded' => base64_encode('/srv/www/gone.bin')), ''), 'purge' => array(TRUE, '', ''));
list ($purgeStatus, $purgeSaid) = printed('runPurgeCommand', array($keptId.'/', TRUE));
check('an identifier typed with a slash is read & removed without it', $purgeStatus === 0 && $StubFacts === array(array('Id' => $keptId), array('Id' => $keptId)) && $purgeSaid === PHP_EOL.'Removed.'.PHP_EOL.PHP_EOL, json_encode($StubFacts).$purgeSaid);
check('removing a file for good is logged as a warning', logged('WARNING!!! The quarantined file') === array('WARNING!!! The quarantined file '.$keptId.', which was /srv/www/gone.bin, was removed for good.'), json_encode($TestLog));
newCommand();
eventFolder('p11c-purge-refused');
list ($purgeStatus, $purgeSaid) = printed('runPurgeCommand', array('', TRUE));
check('--app-purge with no identifier says how it is typed, exits 2 & asks the pipeline nothing', $purgeStatus === 2 && $purgeSaid === PHP_EOL.'Name the quarantined file to remove.'.PHP_EOL.PHP_EOL.'  php protectCore.php --app-purge ID'.PHP_EOL.PHP_EOL && $StubCalls === array(), $purgeSaid);
newCommand();
eventFolder('p11c-purge-long');
awayFromMidnight();
$longId = str_repeat('a', 1200);
$StubAnswers = array('read' => array(FALSE, array(), 'Its record could not be read.'), 'purge' => array(TRUE, '', ''));
list ($purgeStatus, $purgeSaid) = printed('runPurgeCommand', array($longId, TRUE));
check('a file with no record is named by its identifier, cut at 1000 bytes', $purgeStatus === 0 && in_array('WARNING!!! The quarantined file '.$longId.', which was the file kept as '.cut($longId).', was removed for good.', $TestLog, TRUE), json_encode($TestLog));
newCommand();
eventFolder('p11c-not-purged');
$StubAnswers = array('read' => array(TRUE, array('OriginalPath' => '/srv/www/stays.bin', 'OriginalPathBytes' => '/srv/www/stays.bin', 'OriginalPathEncoded' => base64_encode('/srv/www/stays.bin')), ''), 'purge' => array(FALSE, '', $longNotice));
list ($purgeStatus, $purgeSaid) = printed('runPurgeCommand', array($keptId, TRUE));
check('why a file was not removed is printed cut at 1000 bytes', $purgeStatus === 1 && $purgeSaid === PHP_EOL.cut($longNotice).PHP_EOL.PHP_EOL, $purgeSaid);


// Part 11d. From v0.0.8. What a check of coverage on a schedule keeps, by the Event Core itself. Documentation/Build/Tests/test_hrprotect_check-cli.php holds what is handed to it.
newCommand();
eventFolder('p11d');
awayFromMidnight();
$checkedAt = time() - 3600;
$lostSaid = noteCoverageChange(array('Part' => 'ClamAV', 'Change' => 'lost', 'From' => 'ready', 'To' => 'unable', 'Category' => 1, 'Note' => 'A tool it cannot run without is not on this server.'), $checkedAt);
$lostKept = lastEvent();
check('a part that stopped watching is an event the core keeps: coverage.lost, of the category the part works for', count(eventsKept()) === 1 && field($lostKept, 'Record') === 1 && field($lostKept, 'Source') === 'coverage' && field($lostKept, 'Kind') === 'coverage.lost' && field($lostKept, 'Category') === 1 && field($lostKept, 'Severity') === 'high' && field($lostKept, 'Summary') === $lostSaid, json_encode($lostKept));
check('it names the part, & holds what state it was in, what state it is in, why & when the last check looked', field($lostKept, 'Subject') === array('Part' => 'ClamAV') && field($lostKept, 'Detail') === array('From' => 'ready', 'To' => 'unable', 'Note' => 'A tool it cannot run without is not on this server.', 'LastCheckedAt' => $checkedAt), json_encode($lostKept));
check('what was kept is an event the core reads back', eventRecordIsValid($lostKept) === TRUE && count($lostKept) === 13);
$gainedSaid = noteCoverageChange(array('Part' => 'Event Core', 'Change' => 'gained', 'From' => 'off', 'To' => 'ready', 'Category' => 4, 'Note' => 'What is done & found is recorded.'), $checkedAt);
$gainedKept = lastEvent();
check('a part that is watching is one as well: coverage.gained, of severity info', count(eventsKept()) === 2 && field($gainedKept, 'Kind') === 'coverage.gained' && field($gainedKept, 'Category') === 4 && field($gainedKept, 'Severity') === 'info' && field($gainedKept, 'Summary') === $gainedSaid && field($gainedKept, 'Detail') === array('From' => 'off', 'To' => 'ready', 'Note' => 'What is done & found is recorded.', 'LastCheckedAt' => $checkedAt) && eventRecordIsValid($gainedKept) === TRUE, json_encode($gainedKept));
$unlistedSaid = noteCoverageChange(array('Part' => 'Old', 'Change' => 'lost', 'From' => 'ready', 'To' => 'unlisted', 'Category' => 4, 'Note' => ''), $checkedAt);
check('a part that is no longer listed is kept as gone to unlisted, with a note of empty text', field(lastEvent(), 'Severity') === 'medium' && field(field(lastEvent(), 'Detail'), 'To') === 'unlisted' && field(field(lastEvent(), 'Detail'), 'Note') === '' && eventRecordIsValid(lastEvent()) === TRUE, json_encode(lastEvent()));
$sixParts = array(); foreach (array('ScanCore' => 'ready', 'ClamAV' => 'off', 'Quarantine' => 'ready', 'Event Core' => 'ready', 'Scheduled scan' => 'off', 'Scheduled check' => 'ready') as $partName => $partState) $sixParts[] = array('Part' => $partName, 'Kind' => 'pipeline', 'Category' => 1, 'State' => $partState, 'Version' => '', 'Note' => '');
$baselineSaid = noteCoverageBaseline($sixParts, TRUE, 'No check on a schedule has written down what it saw.');
$baselineKept = lastEvent();
check('a check with no earlier one is an event the core keeps: coverage.baseline, of category 4', count(eventsKept()) === 4 && field($baselineKept, 'Kind') === 'coverage.baseline' && field($baselineKept, 'Source') === 'coverage' && field($baselineKept, 'Category') === 4 && field($baselineKept, 'Severity') === 'info' && field($baselineKept, 'Summary') === 'A check of coverage had no earlier one to compare with. It listed 6 part(s) & found coverage whole.' && field($baselineKept, 'Subject') === array(), json_encode($baselineKept));
check('it holds whether coverage was whole, every part by its name with its state, & why no earlier check was read', field($baselineKept, 'Detail') === array('Whole' => TRUE, 'Parts' => array(array('Part' => 'ScanCore', 'State' => 'ready'), array('Part' => 'ClamAV', 'State' => 'off'), array('Part' => 'Quarantine', 'State' => 'ready'), array('Part' => 'Event Core', 'State' => 'ready'), array('Part' => 'Scheduled scan', 'State' => 'off'), array('Part' => 'Scheduled check', 'State' => 'ready')), 'Notice' => 'No check on a schedule has written down what it saw.') && eventRecordIsValid($baselineKept) === TRUE, json_encode(field($baselineKept, 'Detail')));
check('each of the four was a warning of its own, & nothing else was logged', count($TestLog) === 4 && count(logged('WARNING!!! A part stopped watching. ')) === 2 && count(logged('WARNING!!! A part is watching that was not. ')) === 1 && count(logged('WARNING!!! A check of coverage on a schedule had no earlier one to compare with')) === 1, json_encode($TestLog));
list ($listStatus, $listed) = printed('runEventsCommand', array('', ''));
check('--app-events lists the four, each with its kind in its column', $listStatus === 0 && strpos($listed, listedLine($lostKept)) !== FALSE && strpos($listed, listedLine($gainedKept)) !== FALSE && strpos($listed, listedLine($baselineKept)) !== FALSE && strpos($listed, '  4 event(s) are shown.') !== FALSE && strpos($listed, '  high      coverage.lost         ClamAV stopped watching.') !== FALSE && strpos($listed, '  info      coverage.baseline     A check of coverage had no earlier one') !== FALSE, $listed);
list ($listStatus, $listed) = printed('runEventsCommand', array('1', 'high'));
check('& a part that stopped watching & is unable is among what is high', $listStatus === 0 && strpos($listed, listedLine($lostKept)) !== FALSE && strpos($listed, '  1 event(s) are shown.') !== FALSE, $listed);
list ($shownStatus, $shown) = printed('runEventCommand', array(field($baselineKept, 'Id')));
check('--app-event shows the first check whole, with each part & its state', $shownStatus === 0 && json_decode($shown, TRUE) === $baselineKept && strpos($shown, '"Part": "Scheduled check"') !== FALSE, $shown);
// A name & a note that are long, & more parts than a list of an event holds.
newCommand();
eventFolder('p11d-long');
noteCoverageChange(array('Part' => str_repeat('n', 1500), 'Change' => 'lost', 'From' => 'ready', 'To' => 'refused', 'Category' => 1, 'Note' => str_repeat('w', 1500)), $checkedAt);
check('a name & a note of 1500 bytes are each kept cut at 1000, & so is the summary made of them', field(field(lastEvent(), 'Subject'), 'Part') === cut(str_repeat('n', 1500)) && field(field(lastEvent(), 'Detail'), 'Note') === cut(str_repeat('w', 1500)) && field(lastEvent(), 'Summary') === cut(str_repeat('n', 1500)) && eventRecordIsValid(lastEvent()) === TRUE, json_encode(field(lastEvent(), 'Subject')));
$manyParts = array(); for ($partNumber = 0; $partNumber < 80; $partNumber++) $manyParts[] = array('Part' => 'part-'.$partNumber, 'Kind' => 'pipeline', 'Category' => 1, 'State' => 'ready', 'Version' => '', 'Note' => '');
noteCoverageBaseline($manyParts, TRUE, '');
check('a first check of 80 parts is kept with the 64 a list of an event holds, & says in its summary that there were 80', count(field(field(lastEvent(), 'Detail'), 'Parts')) === 64 && field(field(lastEvent(), 'Detail'), 'Parts')[63] === array('Part' => 'part-63', 'State' => 'ready') && strpos(field(lastEvent(), 'Summary'), 'It listed 80 part(s)') !== FALSE && field(field(lastEvent(), 'Detail'), 'Notice') === '' && eventRecordIsValid(lastEvent()) === TRUE, json_encode(count(field(field(lastEvent(), 'Detail'), 'Parts'))));
// The record switched off, & a record that cannot be kept. A check says what it has to say in the log either way.
newCommand();
eventFolder('p11d-off');
$RecordEvents = FALSE;
$offSaid = noteCoverageChange(array('Part' => 'ClamAV', 'Change' => 'lost', 'From' => 'ready', 'To' => 'off', 'Category' => 1, 'Note' => ''), $checkedAt);
check('with the record switched off a part that stopped watching is still said & still a warning, & nothing is kept or said of the record', strpos($offSaid, 'ClamAV stopped watching.') === 0 && count($TestLog) === 1 && count(logged('WARNING!!! A part stopped watching. ClamAV was ready')) === 1 && eventsKept() === array(), json_encode($TestLog));
$RecordEvents = TRUE;
newCommand();
makeFolder(scratchPath('p11d-open'), 0755);
$EventLoc = makeFolder(scratchPath('p11d-open/Events'), 0755);
noteCoverageChange(array('Part' => 'ClamAV', 'Change' => 'lost', 'From' => 'ready', 'To' => 'unable', 'Category' => 1, 'Note' => ''), $checkedAt);
noteCoverageBaseline($sixParts, TRUE, '');
check('with an Events folder that is not root\'s alone each is still a warning, & the command says once that the record is not written to', count($TestLog) === 3 && count(logged('WARNING!!! The event record is neither written to nor read by this command, because the Event Core is unable.')) === 1 && count(logged('WARNING!!! A part stopped watching.')) === 1 && count(logged('WARNING!!! A check of coverage on a schedule had no earlier one')) === 1 && eventsKept() === array(), json_encode($TestLog));


// Part 12. Nothing here failed to purge its memory.
newCommand();
check('no command in this suite raised error 40000, which is memory that could not be purged', $PurgeFailures === 0, (string)$PurgeFailures);

finish('test_hrprotect_events');
