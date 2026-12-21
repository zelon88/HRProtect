<?php
// HRProtect v1.0.0 on the HRProprietary Engine v5.1.5. The unit suite of coverage in protectCore.php: where each part is said to
// stand, what --probe adds, what whole means, & what --app-coverage prints & exits with.
//
//   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_hrprotect_coverage-cli.php /path/to/HRProtect
//
// The Engine is a set of stand-ins here. Which pipelines the contract accepts, which the Engine kept, which tools are installed,
// whether a pipeline loads, what the Event Core says & what a scanner makes of the file it is handed are each what a check sets.
// The ten functions of coverage, verifyGlobals() & applicationHelpInfo() are the tree's own, lifted as the tree has them, with
// the kernel's readComponentVersion(), printableText(), redeclare() & purgeSensitiveMemory().
// A pipeline the Engine did not keep has its version read from a file, so the suite writes such files beneath its scratch folder
// & has $InstLoc name that folder. The suite removes nothing. probeCoverageRows() removes two trees through the kernel, & the
// kernel's remover is a stand-in here that keeps what it was asked to remove & removes nothing.
// Documentation/Build/Tests/test_hrprotect_detach-cli.php runs the same functions with the real lock, the real folders & a scanner that is a stub.
// Documentation/Build/Tests/hrprotect-e2e.sh runs the command itself, with everything real.
// Every check was written for v0.0.5, but for one of section 1, which was written after v0.0.6 for a change by rule to verifyGlobals(),
// & for the checks of v0.0.7, which gave coverage a row for the scan on a schedule. That row is a stand-in here, which says what a check set.
// Documentation/Build/Tests/test_hrprotect_schedule-cli.php holds the function that makes the row to what it says, & Documentation/Build/Tests/test_hrprotect_detach-cli.php runs it with everything else real.
// v0.0.8 gave coverage a row for the check on a schedule as well. It is a stand-in here too. Documentation/Build/Tests/test_hrprotect_check-cli.php holds the function that makes it
// to what it says, & Documentation/Build/Tests/test_hrprotect_detach-cli.php runs it with everything else real.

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
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$EngineApplicationVersion = '0.0.8';
$base = makeFolder(scratchPath('coverage'), 0755);
$InstLoc = makeFolder(scratchPath('coverage/install'), 0755);
$DataRootLoc = makeFolder(scratchPath('coverage/data'), 0755);
$lockFile = writeScratchFile(scratchPath('coverage/scan.lock'), '', 0600);

// probeCoverageRows() removes what the scanners were handed, through the kernel. That is the one call the suite expects, & here it removes nothing.
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'printableText', 'readComponentVersion'), array());
liftFunctions($tree.'/protectCore.php', array('verifyGlobals', 'applicationHelpInfo', 'pipelineShortfall', 'scannerShortfall', 'unkeptPipelineStanding', 'keptPipelineStanding', 'pipelineCoverageRow', 'eventCoreCoverageRow', 'loadCoverageRows', 'gatherCoverage', 'coverageShortfall', 'printCoverageParts', 'runCoverageCommand'), array());
liftFunctions($tree.'/protectCore.php', array('probeCoverageRows'), array('removeTreeWithoutFollowing'));

// The stand-ins. Each answers what a check set, & keeps what it was asked.
$Accepted = $Tools = $Providers = $Loads = $Probes = $RemovalFails = array();
$AcceptedCalls = $EventLoads = $PrepareCalls = 0;
$ToolCalls = $LoadCalls = $ProbeCalls = $Removals = array();
$Standing = array('ready', '0.0.3', '');
$Loaded = array(TRUE, 'ready', '');
$PrepareMode = 'start';
$RefusalNotice = '';
$HeldHandle = FALSE;
function getAcceptedPipelines() { global $Accepted, $AcceptedCalls; $AcceptedCalls++; return $Accepted; }
function pipelineToolsAreInstalled($folder) { global $Tools, $ToolCalls; $ToolCalls[] = $folder; return isset($Tools[$folder]) ? $Tools[$folder] : array(TRUE, array()); }
// The Engine's pipelineMayBeOffered(), from its v5.1.0, which HRProtect asks from v0.0.9. It says of a pipeline's tools what pipelineToolsAreInstalled() says here,
// & of its approvals what a check set in $Approvals: the approvals that are not current, keyed by the name of the dependency, & whether the record was read.
// What it says first is what was said of the tools wherever that is not TRUE, so a check can have the Engine say something that is no boolean,
// & a check can set that answer itself in $Offers, to have the Engine say what it never would.
$Approvals = $Offers = $OfferCalls = array();
function pipelineMayBeOffered($folder) {
  global $Approvals, $Offers, $OfferCalls;
  $OfferCalls[] = $folder;
  list ($toolsAreInstalled, $unmetRequirements) = pipelineToolsAreInstalled($folder);
  $lackingApprovals = isset($Approvals[$folder]) ? $Approvals[$folder][0] : array();
  $recordWasRead = isset($Approvals[$folder]) ? $Approvals[$folder][1] : TRUE;
  $mayBeOffered = ($toolsAreInstalled !== TRUE) ? $toolsAreInstalled : (count($lackingApprovals) === 0 && $recordWasRead === TRUE);
  if (array_key_exists($folder, $Offers)) $mayBeOffered = $Offers[$folder];
  return array($mayBeOffered, $unmetRequirements, $lackingApprovals, $recordWasRead); }
// The Engine names the first pipeline it kept that provides a scanner. A check may name another, as where two pipelines provide one scanner.
function scannerPipelineFolder($family) {
  global $Pipelines, $Providers;
  if (isset($Providers[$family])) return $Providers[$family];
  if (is_array($Pipelines)) foreach ($Pipelines as $folder => $record) if (is_array($record) && isset($record['Kind'], $record['Family']) && $record['Kind'] === 'scanner' && strtolower($record['Family']) === $family) return $folder;
  return ''; }
// The Engine's scannerIsInstalled() is whether the Engine offers the pipeline that provides a scanner, from its v5.1.0. Here it asks without being counted.
function scannerIsInstalled($family) { global $Tools, $Approvals, $Offers; $folder = scannerPipelineFolder($family); if ($folder === '') return FALSE; if (array_key_exists($folder, $Offers)) return $Offers[$folder] === TRUE;
  return (!isset($Tools[$folder]) or $Tools[$folder][0] === TRUE) && (!isset($Approvals[$folder]) or (count($Approvals[$folder][0]) === 0 && $Approvals[$folder][1] === TRUE)); }
function loadPipelineCore($folder) { global $Loads, $LoadCalls; $LoadCalls[] = $folder; return isset($Loads[$folder]) ? $Loads[$folder] : array(TRUE, 'operateOn'.$folder); }
function eventCoreStanding() { global $Standing; return $Standing; }
// The row of the scan on a schedule, from v0.0.7, which the tree's own scheduleCoverageRow() makes. Here it is what a check set, & how often it was asked is kept.
$ScheduleRow = array(); $ScheduleCalls = 0;
function scheduleCoverageRow() { global $ScheduleRow, $ScheduleCalls; $ScheduleCalls++; return $ScheduleRow; }
// The row of the check on a schedule, from v0.0.8, which the tree's own checkCoverageRow() makes. Here it is what a check set as well.
$CheckRow = array(); $CheckCalls = 0;
function checkCoverageRow() { global $CheckRow, $CheckCalls; $CheckCalls++; return $CheckRow; }
function loadEventCore() { global $Loaded, $EventLoads; $EventLoads++; return $Loaded; }
// What makes the scan folder ready. As a check asks, it takes a real lock on a file of the suite's own & says a scan may start,
// says the folder could not be made ready, says so while it holds the lock, as the tree's own does where a folder cannot be made
// after the lock was taken, or says the lock is held.
function prepareScanFolders() {
  global $PrepareMode, $RefusalNotice, $PrepareCalls, $HeldHandle, $lockFile, $base, $ScanStageDir, $ScanScratchDir;
  $PrepareCalls++;
  if ($PrepareMode === 'held') return array(FALSE, FALSE, 'Another scan is running, or  --app-coverage --probe  is, & one of them runs at a time.', TRUE);
  if ($PrepareMode === 'refuse') return array(FALSE, FALSE, $RefusalNotice, FALSE);
  $HeldHandle = fopen($lockFile, 'c');
  if (!is_resource($HeldHandle) or !flock($HeldHandle, LOCK_EX | LOCK_NB)) testStop('The suite could not take the lock it stands a scan\'s in with.');
  if ($PrepareMode === 'refuse holding the lock') return array(FALSE, $HeldHandle, 'The scan folder at '.$base.'/Stage could not be made ready.', FALSE);
  $ScanStageDir = $base.'/Stage'; $ScanScratchDir = $base.'/Scratch';
  return array(TRUE, $HeldHandle, '', FALSE); }
function probeScanner($family) { global $Probes, $ProbeCalls; $ProbeCalls[] = $family; return isset($Probes[$family]) ? $Probes[$family] : array(TRUE, TRUE, 'clean'); }
function removeTreeWithoutFollowing($path) { global $Removals, $RemovalFails; $Removals[] = $path; return in_array($path, $RemovalFails, TRUE) ? array(FALSE, 'It is in use.') : array(TRUE, ''); }
function engineApplicationEntryPoint() { return 'protectCore.php'; }

// Says whether the lock a stand-in took has been given up, by taking it & giving it up again.
function lockIsFree() { global $lockFile; $probe = fopen($lockFile, 'c'); $free = flock($probe, LOCK_EX | LOCK_NB); if ($free) flock($probe, LOCK_UN); fclose($probe); return $free; }
// A row, as gatherCoverage() describes one.
function row($part, $kind, $category, $state, $version, $note) { return array('Part' => $part, 'Kind' => $kind, 'Category' => $category, 'State' => $state, 'Version' => $version, 'Note' => $note); }
// Writes the pipelineConfig.php of a pipeline the Engine did not keep, beneath the scratch folder $InstLoc names.
function configFor($folder, $body) { global $InstLoc; makeFolder($InstLoc.'/Resources/Pipelines/'.$folder, 0755); return writeScratchFile($InstLoc.'/Resources/Pipelines/'.$folder.'/pipelineConfig.php', $body, 0644); }
// The version each part reports as this tree ships it, read out of the file that declares it, from v0.0.9. One that cannot be read is empty.
function shippedVersions($tree) {
  $pipelineLine = '/^\s*\$PipelineVersion = \'v?([0-9A-Za-z.]+)\';/m';
  $declared = array(
    'HRProtect' => array('/protectCore.php', '/^\s*\$HRProtectVersion = \'v?([0-9A-Za-z.]+)\';/m'),
    'ScanCore' => array('/Resources/Pipelines/ScanCore/pipelineConfig.php', $pipelineLine),
    'ClamAV' => array('/Resources/Pipelines/ClamAV/pipelineConfig.php', $pipelineLine),
    'Quarantine' => array('/Resources/Pipelines/Quarantine/pipelineConfig.php', $pipelineLine),
    'Event Core' => array('/Resources/Engine/Cores/eventCore.php', '/^\s*\$EventCoreVersion = \'v?([0-9A-Za-z.]+)\';/m'));
  $versions = array();
  foreach ($declared as $part => $where) $versions[$part] = (preg_match($where[1], (string)@file_get_contents($tree.$where[0]), $found) === 1) ? $found[1] : '';
  return $versions; }
// HRProtect as it is shipped, on a server that has every tool: three pipelines the Engine kept, ScanCore the default, an infected file quarantined & the record kept.
function standard() {
  global $Pipelines, $Accepted, $Tools, $Approvals, $Offers, $OfferCalls, $Providers, $Loads, $Probes, $RemovalFails, $Standing, $Loaded, $PrepareMode, $RefusalNotice, $DefaultVirusScanner, $InfectedFileAction, $SuspiciousFileAction, $base;
  global $AcceptedCalls, $EventLoads, $PrepareCalls, $ToolCalls, $LoadCalls, $ProbeCalls, $Removals, $TestLog, $ScheduleRow, $ScheduleCalls, $CheckRow, $CheckCalls;
  $CheckRow = array('Part' => 'Scheduled check', 'Kind' => 'timer', 'Category' => 4, 'State' => 'off', 'Version' => '', 'Note' => 'Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it.'); $CheckCalls = 0;
  $ScheduleRow = array('Part' => 'Scheduled scan', 'Kind' => 'timer', 'Category' => 1, 'State' => 'off', 'Version' => '', 'Note' => 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled.'); $ScheduleCalls = 0;
  $Pipelines = array('ScanCore' => array('Kind' => 'scanner', 'Family' => 'ScanCore', 'Version' => '0.0.2'), 'ClamAV' => array('Kind' => 'scanner', 'Family' => 'ClamAV', 'Version' => '0.0.2'), 'Quarantine' => array('Kind' => 'file', 'Family' => 'Quarantine', 'Version' => '0.0.3'));
  $Accepted = array('ScanCore' => 'v0.0.2', 'ClamAV' => 'v0.0.2', 'Quarantine' => 'v0.0.3');
  $Tools = $Approvals = $Offers = $OfferCalls = $Providers = $Loads = $Probes = $RemovalFails = array();
  $Standing = array('ready', '0.0.3', ''); $Loaded = array(TRUE, 'ready', '');
  $PrepareMode = 'start'; $RefusalNotice = 'The folder '.$base.'/Quarantine is not root\'s alone.';
  $DefaultVirusScanner = 'scancore'; $InfectedFileAction = 'quarantine'; $SuspiciousFileAction = 'report';
  $AcceptedCalls = $EventLoads = $PrepareCalls = 0;
  $ToolCalls = $LoadCalls = $ProbeCalls = $Removals = $TestLog = array(); }
// Runs --app-coverage & hands back its exit status & what it printed.
function coverage($typedValue, $probeWasAsked) { ob_start(); $status = runCoverageCommand($typedValue, $probeWasAsked); $printed = (string)ob_get_clean(); return array($status, $printed); }
// The rows of HRProtect as it is shipped, which many checks begin from.
$scanCoreRow = row('ScanCore', 'scanner', 1, 'ready', '0.0.2', 'It is the default scanner.');
$clamRow = row('ClamAV', 'scanner', 1, 'off', '0.0.2', 'It is not the default scanner, so a scan runs it only where it is named, or with all.');
$quarantineRow = row('Quarantine', 'file', 1, 'ready', '0.0.3', 'A file a scan finds infected is quarantined.');
$eventRow = row('Event Core', 'core', 4, 'ready', '0.0.3', 'What is done & found is recorded.');
$scheduleRow = row('Scheduled scan', 'timer', 1, 'off', '', 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled.');
$checkRow = row('Scheduled check', 'timer', 4, 'off', '', 'Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it.');
$judged = ' It judged a file of this application\'s own.';
$noDefault = 'No scanner is ready for a scan that names none. --Default Virus Scanner-- in config.php is ';
$lockNotice = 'Another scan is running, or  --app-coverage --probe  is, & one of them runs at a time.';


// 1. The four things, & which part works for which. verifyGlobals() sets both, & the contract says which pipelines there are.
// From v0.0.9 the kernel names the Events folder & the Engine keeps what a command has learned of the Event Core, so verifyGlobals() sets none of the four.
$EventLoc = 'what the kernel named'; $EventCoreState = 'what the Engine learned'; $EventCoreNotice = 'what the Engine was told'; $EventRecordFailed = 'what the Engine said';
list ($globalsAreVerified) = verifyGlobals();
check('the four things are set by number, in their order', $globalsAreVerified === TRUE && $ProtectionCategories === array(1 => 'This machine', 2 => 'This server', 3 => 'This network', 4 => 'The blue team'), json_encode($ProtectionCategories));
check('each part is placed under one of them, the scan on a schedule among them from v0.0.7 & the check on a schedule from v0.0.8', $PartCategories === array('ScanCore' => 1, 'ClamAV' => 1, 'Quarantine' => 1, 'Event Core' => 4, 'Scheduled scan' => 1, 'Scheduled check' => 4), json_encode($PartCategories));
check('& where a run on a schedule is written down is in the scan folder', $ScheduleStateFile === $DataRootLoc.'/Scans/schedule.state' && $ScanStateFile === $DataRootLoc.'/Scans/scan.state', json_encode($ScheduleStateFile));
check('& so is where a check on a schedule writes down what it saw, from v0.0.8', $CoverageStateFile === $DataRootLoc.'/Scans/coverage.state', json_encode($CoverageStateFile));
// After v0.0.6. What else verifyGlobals() sets, which a scan reads & no check held.
check('& how long a scan is waited for, when it sets a scanner aside & what may be done with a file are set', $ScanStartWait === 30 && $ScanStopWait === 30 && $ScanBreakerLimit === 3 && $FileActions === array('quarantine', 'report'), json_encode(array($ScanStartWait, $ScanStopWait, $ScanBreakerLimit, $FileActions)));
check('& what the kernel & the Engine keep of the event record is left as each set it, from v0.0.9', $EventLoc === 'what the kernel named' && $EventCoreState === 'what the Engine learned' && $EventCoreNotice === 'what the Engine was told' && $EventRecordFailed === 'what the Engine said', json_encode(array($EventLoc, $EventCoreState, $EventCoreNotice, $EventRecordFailed)));
$contract = (string)file_get_contents($tree.'/Resources/Contract/app-engine-config.php');
$contractNames = array();
if (preg_match('/^\$EngineAcceptedPipelines\s*=\s*array\(([^;]*)\);/m', $contract, $found) === 1) { preg_match_all('/\'([A-Za-z0-9_-]+)\'\s*=>/', $found[1], $names); $contractNames = $names[1]; }
$unplaced = array_values(array_diff($contractNames, array_keys($PartCategories)));
check('every pipeline the contract HRProtect ships with accepts has a place', count($contractNames) >= 3 && $unplaced === array(), json_encode(array($contractNames, $unplaced)));
check('& every place a part is given is one of the four', array_values(array_diff(array_values($PartCategories), array_keys($ProtectionCategories))) === array());


// 2. A pipeline the Engine kept.
standard();
check('the default scanner is ready', pipelineCoverageRow('ScanCore', 'v0.0.2') === $scanCoreRow, json_encode(pipelineCoverageRow('ScanCore', 'v0.0.2')));
check('a scanner that is not the default is off', pipelineCoverageRow('ClamAV', 'v0.0.2') === $clamRow, json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
check('its tools are looked for by the name of its folder, once for a row', $ToolCalls === array('ScanCore', 'ScanCore', 'ClamAV', 'ClamAV'), json_encode($ToolCalls));
$Tools['ClamAV'] = array(FALSE, array('ClamAV'));
check('one that is off without its tools is still off, & its note names them', pipelineCoverageRow('ClamAV', 'v0.0.2') === row('ClamAV', 'scanner', 1, 'off', '0.0.2', $clamRow['Note'].' It cannot run without ClamAV, which this server does not have.'), json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
$Tools['ClamAV'] = array(FALSE, array('ClamAV', 'Freshclam'));
check('every tool that is missing is named', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'Note') === $clamRow['Note'].' It cannot run without ClamAV & Freshclam, which this server does not have.');
$Tools['ClamAV'] = array(FALSE, array());
check('a tool that is missing & was not named is still said to be missing', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'Note') === $clamRow['Note'].' A tool it cannot run without is not on this server.');
$Tools['ClamAV'] = array('yes', array());
check('tools are installed only where the Engine says TRUE', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'Note') === $clamRow['Note'].' A tool it cannot run without is not on this server.');
standard(); $DefaultVirusScanner = 'clamav'; $Tools['ClamAV'] = array(FALSE, array('ClamAV'));
check('the default scanner without its tools is unable', pipelineCoverageRow('ClamAV', 'v0.0.2') === row('ClamAV', 'scanner', 1, 'unable', '0.0.2', 'It cannot run without ClamAV, which this server does not have. Run  --setup --check-depends .'), json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
check('& the scanner that was the default is off', field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'State') === 'off');


// 2b. From v0.0.9. From its v5.1.0 the Engine offers a pipeline only where its tools are installed &, where config.php requires current approvals,
// where every dependency the pipeline's record names holds one. It runs no pipeline it does not offer, so the row of one says so & why.
// Until v0.0.9 only the tools were asked after, & the row of a scanner no scan could run said ready.
$because = 'It is not offered, because --Require Current Dependency Approvals-- is TRUE in config.php & Resources/Pipelines/';
$reason = '--Require Current Dependency Approvals-- is TRUE in config.php & Resources/Pipelines/';
$run = ' Run  --setup --check-depends .';
standard(); $Approvals['ScanCore'] = array(array('Bubblewrap' => array('State' => 'lapsed'), 'ScanCore' => array('State' => 'unaudited')), TRUE);
check('the default scanner the Engine does not offer for want of an approval is unable, & its row names the record & what it does not approve', pipelineCoverageRow('ScanCore', 'v0.0.2') === row('ScanCore', 'scanner', 1, 'unable', '0.0.2', $because.'ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of Bubblewrap & ScanCore.'.$run), json_encode(pipelineCoverageRow('ScanCore', 'v0.0.2')));
check('the Engine is asked whether it offers a pipeline once for a row, by the name of its folder', $OfferCalls === array('ScanCore', 'ScanCore'), json_encode($OfferCalls));
check('& such a scanner is a part that is not watching', coverageShortfall(array(pipelineCoverageRow('ScanCore', 'v0.0.2'))) === 'ScanCore is unable.', coverageShortfall(array(pipelineCoverageRow('ScanCore', 'v0.0.2'))));
$Approvals['ScanCore'] = array(array('ScanCore' => array('State' => 'lapsed')), TRUE);
check('one approval is named alone', field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note') === $because.'ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of ScanCore.'.$run, field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note'));
$Approvals['ScanCore'] = array(array('Curl' => array(), 'Git' => array(), 'PHP' => array()), TRUE);
check('three are joined as tools are, where the Dependency Core is not there to make a sentence of them', field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note') === $because.'ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of Curl & Git & PHP.'.$run, field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note'));
$Approvals['ScanCore'] = array(array(), FALSE);
check('a record that cannot be read is said to be so', field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note') === $because.'ScanCore/DEPENDENCY_APPROVALS.txt cannot be read.'.$run, field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note'));
$Approvals['ScanCore'] = array(array('ScanCore' => array()), FALSE);
check('& that is what is said where an approval is named as well', field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note') === $because.'ScanCore/DEPENDENCY_APPROVALS.txt cannot be read.'.$run, field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note'));
$Approvals['ScanCore'] = array(array('ScanCore' => array()), 'yes'); $Offers['ScanCore'] = FALSE;
check('a record was read only where the Engine says TRUE', field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note') === $because.'ScanCore/DEPENDENCY_APPROVALS.txt cannot be read.'.$run, field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note'));
standard(); $Tools['ScanCore'] = array(FALSE, array('PHP')); $Approvals['ScanCore'] = array(array('ScanCore' => array()), TRUE);
check('a scanner without a tool & without an approval says both, the tool first', field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note') === 'It cannot run without PHP, which this server does not have. '.$because.'ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of ScanCore.'.$run, field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note'));
standard(); $Approvals['ClamAV'] = array(array('ClamAV' => array()), TRUE);
check('a scanner that is off & is not offered is still off, & its note says why no scan could run it', pipelineCoverageRow('ClamAV', 'v0.0.2') === row('ClamAV', 'scanner', 1, 'off', '0.0.2', $clamRow['Note'].' '.$because.'ClamAV/DEPENDENCY_APPROVALS.txt holds no current approval of ClamAV.'), json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
standard(); $Approvals['Quarantine'] = array(array('Tar' => array()), TRUE);
check('a quarantine that is switched on & is not offered is unable', pipelineCoverageRow('Quarantine', 'v0.0.3') === row('Quarantine', 'file', 1, 'unable', '0.0.3', $because.'Quarantine/DEPENDENCY_APPROVALS.txt holds no current approval of Tar.'.$run), json_encode(pipelineCoverageRow('Quarantine', 'v0.0.3')));
standard(); $Offers['ScanCore'] = TRUE; $Tools['ScanCore'] = array(FALSE, array('PHP')); $Approvals['ScanCore'] = array(array('ScanCore' => array()), FALSE);
check('a pipeline the Engine offers is ready, whatever else the Engine says of it', pipelineCoverageRow('ScanCore', 'v0.0.2') === $scanCoreRow, json_encode(pipelineCoverageRow('ScanCore', 'v0.0.2')));
check('& nothing is said to keep it back', pipelineShortfall('ScanCore') === array(TRUE, '', ''), json_encode(pipelineShortfall('ScanCore')));
// What keeps a pipeline back, as pipelineShortfall() hands it to whatever makes a sentence of it.
standard();
check('nothing keeps back a pipeline the Engine offers', pipelineShortfall('ScanCore') === array(TRUE, '', ''), json_encode(pipelineShortfall('ScanCore')));
$Tools['ClamAV'] = array(FALSE, array('ClamAV', 'Freshclam'));
check('its tools do where they are not installed, & each is named', pipelineShortfall('ClamAV') === array(FALSE, 'ClamAV & Freshclam', ''), json_encode(pipelineShortfall('ClamAV')));
$Approvals['ClamAV'] = array(array('Bubblewrap' => array(), 'ClamAV' => array()), TRUE);
check('& so do its approvals where they are not current, as a reason a sentence is made around', pipelineShortfall('ClamAV') === array(FALSE, 'ClamAV & Freshclam', $reason.'ClamAV/DEPENDENCY_APPROVALS.txt holds no current approval of Bubblewrap & ClamAV'), json_encode(pipelineShortfall('ClamAV')));
standard(); $Offers['ScanCore'] = 'yes';
check('the Engine offers a pipeline only where it says TRUE, & one it names nothing for is still not run', pipelineShortfall('ScanCore') === array(FALSE, '', ''), json_encode(pipelineShortfall('ScanCore')));
check('the row of such a pipeline says a tool is what it lacks, as it did until v0.0.9', pipelineCoverageRow('ScanCore', 'v0.0.2') === row('ScanCore', 'scanner', 1, 'unable', '0.0.2', 'A tool it cannot run without is not on this server.'.$run), json_encode(pipelineCoverageRow('ScanCore', 'v0.0.2')));
standard(); $Approvals['ScanCore'] = array(array("Bub\x1b[2Jble\nInfected" => array(), 7 => array()), TRUE);
$kept = pipelineShortfall('ScanCore');
check('no name a record gave is said with a control character in it', preg_match('/[\x00-\x1F\x7F]/', $kept[2]) === 0 && $kept[2] === $reason.'ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of Bub?[2Jble?Infected & 7', json_encode($kept));
standard(); $Approvals["Scan\nCore"] = array(array('PHP' => array()), TRUE);
check('nor is the name of a folder', pipelineShortfall("Scan\nCore") === array(FALSE, '', $reason.'Scan?Core/DEPENDENCY_APPROVALS.txt holds no current approval of PHP'), json_encode(pipelineShortfall("Scan\nCore")));
standard(); $Approvals["Scan\nCore"] = array(array(), FALSE);
check('where its record cannot be read either', pipelineShortfall("Scan\nCore") === array(FALSE, '', $reason.'Scan?Core/DEPENDENCY_APPROVALS.txt cannot be read'), json_encode(pipelineShortfall("Scan\nCore")));
standard(); $Approvals['ScanCore'] = array(array(str_repeat('a', 1500) => array()), TRUE); $Approvals[str_repeat('P', 1500)] = array(array('PHP' => array()), TRUE);
check('the approvals that are named are cut', field(pipelineShortfall('ScanCore'), 2) === $reason.'ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of '.cutOf(str_repeat('a', 1500)), json_encode(strlen(field(pipelineShortfall('ScanCore'), 2))));
check('& so is the name of a folder', field(pipelineShortfall(str_repeat('P', 1500)), 2) === $reason.cutOf(str_repeat('P', 1500)).'/DEPENDENCY_APPROVALS.txt holds no current approval of PHP', json_encode(strlen(field(pipelineShortfall(str_repeat('P', 1500)), 2))));
standard(); $Tools['ScanCore'] = array(FALSE, array("To\x1b[2Jol", 7));
check('the tools that are named are fit to print, whatever the Engine names', pipelineShortfall('ScanCore') === array(FALSE, 'To?[2Jol & 7', ''), json_encode(pipelineShortfall('ScanCore')));
// Why a scanner that is installed is not offered, as a scan & -v are handed it by scannerShortfall().
standard();
check('a scanner that can be run is kept back by nothing', scannerShortfall('scancore') === '' && $OfferCalls === array('ScanCore'), json_encode(array(scannerShortfall('scancore'), $OfferCalls)));
standard();
check('nor is a name no pipeline provides, & the Engine is asked nothing of it', scannerShortfall('nosuch') === '' && $OfferCalls === array(), json_encode($OfferCalls));
standard(); $Tools['ClamAV'] = array(FALSE, array('ClamAV')); $Approvals['ClamAV'] = array(array('ClamAV' => array()), TRUE);
check('a scanner without its tools is not installed, so nothing is said of its approvals', scannerShortfall('clamav') === '', scannerShortfall('clamav'));
standard(); $Approvals['ClamAV'] = array(array('Bubblewrap' => array(), 'ClamAV' => array()), TRUE);
check('one that is installed & is not offered is kept back by its approvals, & the reason is handed back', scannerShortfall('clamav') === $reason.'ClamAV/DEPENDENCY_APPROVALS.txt holds no current approval of Bubblewrap & ClamAV', scannerShortfall('clamav'));
standard(); $Providers['clamav'] = 'ClamAV-Daemon'; $Approvals['ClamAV-Daemon'] = array(array('ClamAV' => array()), FALSE);
check('it is asked of the pipeline the Engine says provides the scanner', scannerShortfall('clamav') === $reason.'ClamAV-Daemon/DEPENDENCY_APPROVALS.txt cannot be read' && $OfferCalls === array('ClamAV-Daemon'), json_encode(array(scannerShortfall('clamav'), $OfferCalls)));
standard(); $Offers['ScanCore'] = FALSE;
check('a scanner the Engine does not offer & names nothing for is called not installed, as it was', scannerShortfall('scancore') === '', scannerShortfall('scancore'));
standard(); $Offers['ScanCore'] = TRUE; $Approvals['ScanCore'] = array(array('ScanCore' => array()), TRUE);
check('nothing keeps back a scanner the Engine offers, whatever else the Engine says of it', scannerShortfall('scancore') === '', scannerShortfall('scancore'));
// A scan asks the Engine's scannerIsInstalled() before it runs a scanner, & so does --probe before it hands one a file.
standard(); $Approvals['ScanCore'] = array(array('ScanCore' => array()), TRUE); $Approvals['ClamAV'] = array(array('ClamAV' => array()), TRUE);
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('with --probe no scanner the Engine does not offer is handed a file, & coverage is not whole', $gathered === TRUE && $whole === FALSE && $ProbeCalls === array() && field(field($rows, 0), 'State') === 'unable' && field(field($rows, 1), 'State') === 'off', json_encode(array($gathered, $whole, $ProbeCalls, $rows)));
// The Pipeline Core is detachable. The two functions are lifted into a namespace here, so that it can be said not to be loaded for a check.
standInFor('unloaded', array('function_exists'));
liftFunctionsInto('unloaded', $tree.'/protectCore.php', array('pipelineShortfall', 'scannerShortfall'), array());
standard(); $Approvals['ScanCore'] = array(array('ScanCore' => array()), TRUE);
setHooks(array('function_exists' => function ($arguments, $count) { return ($arguments[0] === 'pipelineMayBeOffered') ? array('answer', FALSE) : NULL; }));
$unloaded = \unloaded\pipelineShortfall('ScanCore');
check('with no Pipeline Core loaded no pipeline is run, nothing is asked & nothing is named', $unloaded === array(FALSE, '', '') && $OfferCalls === array(), json_encode(array($unloaded, $OfferCalls)));
check('so no scanner is said to be kept back by an approval', \unloaded\scannerShortfall('scancore') === '' && $OfferCalls === array(), json_encode($OfferCalls));
setHooks(array('function_exists' => function ($arguments, $count) { return ($arguments[0] === 'scannerPipelineFolder') ? array('answer', FALSE) : NULL; }));
check('& where it cannot be asked which pipeline provides a scanner, nothing is asked of any', \unloaded\scannerShortfall('scancore') === '' && $OfferCalls === array(), json_encode($OfferCalls));
setHooks(array());
check('with the Pipeline Core there, the same scanner is said to be kept back', \unloaded\scannerShortfall('scancore') === $reason.'ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of ScanCore', \unloaded\scannerShortfall('scancore'));
// The Dependency Core names a list in a sentence, & it is loaded wherever the Engine read a record. It is lifted last, because it is there from then on.
liftFunctions($tree.'/Resources/Engine/Cores/dependencyCore.php', array('namesInSentence'), array());
standard(); $Approvals['ScanCore'] = array(array('Curl' => array(), 'Git' => array(), 'PHP' => array()), TRUE);
check('with the Dependency Core there, the approvals are named as the Engine names a list in a sentence', field(pipelineShortfall('ScanCore'), 2) === $reason.'ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of Curl, Git & PHP', field(pipelineShortfall('ScanCore'), 2));
standard(); $Approvals['ScanCore'] = array(array("Cu\x07rl" => array(), 'Git' => array(), 'PHP' => array()), TRUE);
check('& what it made of them is still fit to print', field(pipelineShortfall('ScanCore'), 2) === $reason.'ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of Cu?rl, Git & PHP', field(pipelineShortfall('ScanCore'), 2));
standard();
standard(); $DefaultVirusScanner = " ScanCore\t";
check('the default scanner is read in any case, with the space around it taken off', pipelineCoverageRow('ScanCore', 'v0.0.2') === $scanCoreRow && field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'State') === 'off');
standard(); $DefaultVirusScanner = ' ALL '; $Tools['ClamAV'] = array(FALSE, array('ClamAV'));
check('where every scanner is the default each is ready', pipelineCoverageRow('ScanCore', 'v0.0.2') === row('ScanCore', 'scanner', 1, 'ready', '0.0.2', 'Every scanner is the default, so a scan runs it.'), json_encode(pipelineCoverageRow('ScanCore', 'v0.0.2')));
check('& one without its tools is unable', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'State') === 'unable');
standard(); $DefaultVirusScanner = 'clamv';
check('a default no scanner goes by leaves every scanner off', field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'State') === 'off' && field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'State') === 'off');
// Two pipelines that provide one scanner. The Engine runs the first, so the other is never run, whatever config.php says.
standard(); $Providers['clamav'] = 'ClamAV-Daemon';
$shadowed = row('ClamAV', 'scanner', 1, 'off', '0.0.2', 'Another pipeline provides the clamav scanner & the Engine runs that one, so no scan runs this one.');
check('a scanner another pipeline provides is off', pipelineCoverageRow('ClamAV', 'v0.0.2') === $shadowed, json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
$DefaultVirusScanner = 'clamav';
check('even where it is the default', pipelineCoverageRow('ClamAV', 'v0.0.2') === $shadowed);
$DefaultVirusScanner = 'all'; $Tools['ClamAV'] = array(FALSE, array('ClamAV'));
check('& even where every scanner is, & its tools are missing', pipelineCoverageRow('ClamAV', 'v0.0.2') === $shadowed);
// The quarantine.
standard();
check('the quarantine is ready where an infected file is sent to it', pipelineCoverageRow('Quarantine', 'v0.0.3') === $quarantineRow, json_encode(pipelineCoverageRow('Quarantine', 'v0.0.3')));
$SuspiciousFileAction = ' Quarantine ';
check('& says so of both where both are, in any case', field(pipelineCoverageRow('Quarantine', 'v0.0.3'), 'Note') === 'A file a scan finds infected or suspicious is quarantined.');
$InfectedFileAction = 'report';
check('& of a suspicious file alone', pipelineCoverageRow('Quarantine', 'v0.0.3') === row('Quarantine', 'file', 1, 'ready', '0.0.3', 'A file a scan finds suspicious is quarantined.'));
$SuspiciousFileAction = 'report';
check('it is off where nothing is sent to it', pipelineCoverageRow('Quarantine', 'v0.0.3') === row('Quarantine', 'file', 1, 'off', '0.0.3', 'config.php says every file a scan finds is reported & left where it is.'), json_encode(pipelineCoverageRow('Quarantine', 'v0.0.3')));
$InfectedFileAction = array('quarantine'); $SuspiciousFileAction = 'quarantined';
check('a setting that is not the word quarantine sends nothing to it', field(pipelineCoverageRow('Quarantine', 'v0.0.3'), 'State') === 'off');
standard(); $Tools['Quarantine'] = array(FALSE, array('Tar'));
check('a quarantine that is switched on without a tool is unable', pipelineCoverageRow('Quarantine', 'v0.0.3') === row('Quarantine', 'file', 1, 'unable', '0.0.3', 'It cannot run without Tar, which this server does not have. Run  --setup --check-depends .'));
$InfectedFileAction = 'report';
check('& off where it is switched off, whatever tool is missing', field(pipelineCoverageRow('Quarantine', 'v0.0.3'), 'State') === 'off');
// A pipeline this application knows no switch for.
standard(); $Pipelines['Sweeper'] = array('Kind' => 'operation', 'Family' => 'Sweeper', 'Version' => '1.2');
check('any other pipeline is ready where its tools are installed, & is placed nowhere', pipelineCoverageRow('Sweeper', 'v1.2') === row('Sweeper', 'operation', 0, 'ready', '1.2', ''), json_encode(pipelineCoverageRow('Sweeper', 'v1.2')));
$Tools['Sweeper'] = array(FALSE, array('Broom'));
check('& unable where they are not', pipelineCoverageRow('Sweeper', 'v1.2') === row('Sweeper', 'operation', 0, 'unable', '1.2', 'It cannot run without Broom, which this server does not have. Run  --setup --check-depends .'));
$Pipelines['Sweeper'] = array('Kind' => 'scanner', 'Family' => 'Quarantine', 'Version' => '1.2'); $Tools = array(); $InfectedFileAction = 'report'; $SuspiciousFileAction = 'report'; $DefaultVirusScanner = 'quarantine';
check('only the pipeline in the Quarantine folder is the quarantine', pipelineCoverageRow('Sweeper', 'v1.2') === row('Sweeper', 'scanner', 0, 'ready', '1.2', 'It is the default scanner.'), json_encode(pipelineCoverageRow('Sweeper', 'v1.2')));
// What a record holds is not trusted to be whole, or fit to print.
standard(); $Pipelines['Bare'] = array();
check('a record that says nothing of itself is a pipeline with no version', pipelineCoverageRow('Bare', 'v1') === row('Bare', 'pipeline', 0, 'ready', '', ''), json_encode(pipelineCoverageRow('Bare', 'v1')));
$Pipelines['Bare'] = array('Kind' => '', 'Family' => array('x'), 'Version' => 12);
check('nor is one that says it wrongly taken at its word', pipelineCoverageRow('Bare', 'v1') === row('Bare', 'pipeline', 0, 'ready', '', ''), json_encode(pipelineCoverageRow('Bare', 'v1')));
standard(); $DefaultVirusScanner = 'all'; $Pipelines['ScanCore']['Version'] = "0.0.2\x1b[2J\n"; $Pipelines['ScanCore']['Kind'] = 'scanner'; $Tools['ScanCore'] = array(FALSE, array("Scan\nCore\x07"));
$printed = pipelineCoverageRow('ScanCore', 'v0.0.2');
check('nothing a record or the Engine says reaches a row with a control character in it', preg_match('/[\x00-\x1F\x7F]/', implode('', array_map('strval', $printed))) === 0 && strpos($printed['Version'], '0.0.2') === 0 && strpos($printed['Note'], 'It cannot run without Scan') === 0, json_encode($printed));
standard(); $Pipelines['Sweeper'] = array('Kind' => "oper\nation\x1b[2J", 'Family' => "Swee\nper", 'Version' => "1.2\n.3");
$printed = pipelineCoverageRow('Sweeper', 'v1.2');
check('a kind & a version that hold a line break reach a row without one', preg_match('/[\x00-\x1F\x7F]/', implode('', array_map('strval', $printed))) === 0 && strpos($printed['Kind'], 'oper') === 0 && strpos($printed['Version'], '1.2') === 0 && $printed['State'] === 'ready', json_encode($printed));
standard(); $Pipelines['ClamAV']['Family'] = "Clam\nAV\x1b[2J"; $Providers["clam\nav\x1b[2j"] = 'ClamAV-Daemon';
$printed = pipelineCoverageRow('ClamAV', 'v0.0.2');
check('the name of a scanner another pipeline provides reaches the note without a line break', $printed['State'] === 'off' && strpos($printed['Note'], 'Another pipeline provides the clam') === 0 && preg_match('/[\x00-\x1F\x7F]/', $printed['Note']) === 0, json_encode($printed));
// What says where a kept pipeline stands says first whether the Engine kept it, & its caller asks the other function where it did not.
standard();
check('a pipeline the Engine kept is said to be kept, with its kind, its state, its version & its note', keptPipelineStanding('ScanCore') === array(TRUE, 'scanner', 'ready', '0.0.2', 'It is the default scanner.'), json_encode(keptPipelineStanding('ScanCore')));
check('one it did not keep is said not to be, is refused until something says more, & has no tool looked for', keptPipelineStanding('Lost') === array(FALSE, 'pipeline', 'refused', '', '') && $ToolCalls === array('ScanCore', 'ScanCore'), json_encode(array(keptPipelineStanding('Lost'), $ToolCalls)));
$Pipelines['Lost'] = 'kept';
check('a record that is no record is not kept', keptPipelineStanding('Lost') === array(FALSE, 'pipeline', 'refused', '', ''));
$Pipelines = NULL;
check('nor is anything where the Engine kept no list', keptPipelineStanding('ScanCore') === array(FALSE, 'pipeline', 'refused', '', ''));
standard(); $PartCategories['ClamAV'] = '3';
check('a place is a whole number', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'Category') === 3);
$PartCategories = 'This machine';
check('& where the places are no list a part has none', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'Category') === 0 && field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'State') === 'ready');
verifyGlobals();


// 3. A pipeline the Engine did not keep. Its version is read again, without executing the file, to tell one that is not installed from one that was refused.
standard(); unset($Pipelines['ClamAV']);
check('a pipeline with no pipelineConfig.php is detached', pipelineCoverageRow('ClamAV', 'v0.0.2') === row('ClamAV', 'pipeline', 1, 'detached', '', 'Resources/Pipelines/ClamAV/pipelineConfig.php is not installed.'), json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
check('its tools are not looked for', $ToolCalls === array());
makeFolder($InstLoc.'/Resources/Pipelines/ClamAV', 0755);
check('a folder with no pipelineConfig.php in it is detached too', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'State') === 'detached');
configFor('ClamAV', "<?php\n// A pipeline that says nothing of its version.\n\$PipelineKind = 'scanner';\n");
check('one that reports no version is refused', pipelineCoverageRow('ClamAV', 'v0.0.2') === row('ClamAV', 'pipeline', 1, 'refused', '', 'It reports no version.'), json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
configFor('ClamAV', "<?php\n\$PipelineVersion = 'v';\n");
check('so is one whose version is nothing but its v', pipelineCoverageRow('ClamAV', 'v0.0.2') === row('ClamAV', 'pipeline', 1, 'refused', '', 'It reports no version.'), json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
configFor('ClamAV', "<?php\n\$PipelineVersion = 'v9.9.9';\n");
check('one of another version is refused, & both versions are said', pipelineCoverageRow('ClamAV', 'v0.0.2') === row('ClamAV', 'pipeline', 1, 'refused', '9.9.9', 'It reports v9.9.9 & the contract accepts v0.0.2.'), json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
configFor('ClamAV', "<?php\n\$PipelineVersion = 'v0.0.2';\n");
$declared = row('ClamAV', 'pipeline', 1, 'refused', '0.0.2', 'It is the version the contract accepts, & the Engine refused what it declares. The log says why.');
check('one of the accepted version that the Engine did not keep is refused for what it declares', pipelineCoverageRow('ClamAV', 'v0.0.2') === $declared, json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
check('the two versions are compared as the Engine compares them, without the v & the space around each', pipelineCoverageRow('ClamAV', '0.0.2') === $declared && pipelineCoverageRow('ClamAV', ' V0.0.2 ') === $declared);
configFor('ClamAV', "<?php\n\$PipelineVersion = ' V0.0.2 ';\n");
check('whichever of the two they are around', pipelineCoverageRow('ClamAV', 'v0.0.2') === $declared, json_encode(pipelineCoverageRow('ClamAV', 'v0.0.2')));
configFor('ClamAV', "<?php\n\$PipelineVersion = '0.0.20';\n");
check('a version that only begins as the accepted one is another version', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'Note') === 'It reports v0.0.20 & the contract accepts v0.0.2.');
configFor('ClamAV', "<?php\n\$PipelineVersion = \"0.0.2\x1b[2J\";\n\$PipelineVersion = '0.0.2\x07';\n");
$printed = pipelineCoverageRow('ClamAV', 'v0.0.2');
check('a version read out of a file reaches a row with no control character in it', preg_match('/[\x00-\x1F\x7F]/', implode('', array_map('strval', $printed))) === 0 && $printed['State'] === 'refused' && strpos($printed['Note'], 'It reports v0.0.2') === 0, json_encode($printed));
configFor('ClamAV', "<?php\n\$PipelineVersion = '0.0\n.9\x1b[2J';\n");
$printed = pipelineCoverageRow('ClamAV', "v0.0\n.2\x07");
check('a version that holds a line break, in the file or in the contract, reaches a row without one', preg_match('/[\x00-\x1F\x7F]/', implode('', array_map('strval', $printed))) === 0 && $printed['State'] === 'refused' && strpos($printed['Version'], '0.0') === 0 && strpos($printed['Note'], 'It reports v0.0') === 0 && strpos($printed['Note'], ' & the contract accepts v0.0') !== FALSE, json_encode($printed));
check('what says where a pipeline the Engine did not keep stands hands back its state, its version & its note', unkeptPipelineStanding('Nowhere', 'v1') === array('detached', '', 'Resources/Pipelines/Nowhere/pipelineConfig.php is not installed.'), json_encode(unkeptPipelineStanding('Nowhere', 'v1')));
$Pipelines['ClamAV'] = 'kept';
check('a record that is no record is a pipeline the Engine did not keep', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'State') === 'refused');
$Pipelines = NULL;
check('& so is every pipeline where the Engine kept no list', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'State') === 'refused' && field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'State') === 'detached');
// A name that is not one a pipeline folder may have is never made into a path. The file below is there to be found by a name that climbs out & back in.
standard(); unset($Pipelines['Quarantine']);
configFor('Quarantine', "<?php\n\$PipelineVersion = 'v0.0.2';\n");
check('a pipeline is found by its own name', field(pipelineCoverageRow('Quarantine', 'v0.0.3'), 'Version') === '0.0.2');
foreach (array('../Pipelines/Quarantine' => 'climbs out of its folder', 'Quarantine/' => 'ends in a separator', "Quarantine\n" => 'ends in a line break', ' Quarantine' => 'begins with a space', '-Quarantine' => 'begins with a dash', '' => 'is empty') as $badName => $why) {
  $refused = pipelineCoverageRow($badName, 'v0.0.2');
  check('a name that '.$why.' is refused, & no file is read for it', $refused['State'] === 'refused' && $refused['Version'] === '' && $refused['Note'] === 'Its name is not one a pipeline may have.' && $refused['Kind'] === 'pipeline' && preg_match('/[\x00-\x1F\x7F]/', $refused['Part']) === 0, json_encode($refused)); }
$refused = pipelineCoverageRow(array('Quarantine'), 'v0.0.2');
check('a name that is no text is refused as an empty one is', $refused === row('', 'pipeline', 0, 'refused', '', 'Its name is not one a pipeline may have.'), json_encode($refused));
$Pipelines['../Pipelines/Quarantine'] = array('Kind' => 'file', 'Family' => 'Quarantine', 'Version' => '0.0.2');
check('& is refused even where the Engine is said to have kept it', field(pipelineCoverageRow('../Pipelines/Quarantine', 'v0.0.2'), 'State') === 'refused' && $ToolCalls === array());
// The two files this section wrote are set aside, so that a pipeline the Engine did not keep is once more one that is not installed.
setAside($InstLoc.'/Resources/Pipelines/ClamAV'); setAside($InstLoc.'/Resources/Pipelines/Quarantine');
standard(); unset($Pipelines['ClamAV'], $Pipelines['Quarantine']);
check('with its folder gone a pipeline is detached again', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'State') === 'detached' && field(pipelineCoverageRow('Quarantine', 'v0.0.3'), 'State') === 'detached');


// 4. The Event Core. It is asked as every command that keeps or reads an event asks it.
standard();
check('a core that is ready says so, with the version that was read', eventCoreCoverageRow() === $eventRow && $EventLoads === 1, json_encode(eventCoreCoverageRow()));
foreach (array('off' => 'config.php has --Record Events-- as FALSE.', 'detached' => 'Resources/Cores/eventCore.php is not installed.', 'refused' => 'It reports v0.0.1 & this application pins v0.0.3.', 'unable' => 'The folder the record is kept in is not root\'s alone.') as $state => $notice) {
  $Loaded = array(FALSE, $state, $notice);
  check('a core that is '.$state.' is said to be, with the reason it gave', eventCoreCoverageRow() === row('Event Core', 'core', 4, $state, '0.0.3', $notice), json_encode(eventCoreCoverageRow())); }
$Loaded = array(FALSE, 'somewhere', 'It cannot say.');
check('a core that stands nowhere HRProtect knows is unable', eventCoreCoverageRow() === row('Event Core', 'core', 4, 'unable', '0.0.3', 'It cannot say.'));
$Loaded = array(FALSE, TRUE, 'It said TRUE.');
check('a state that is no text is no state HRProtect knows either', eventCoreCoverageRow() === row('Event Core', 'core', 4, 'unable', '0.0.3', 'It said TRUE.'), json_encode(eventCoreCoverageRow()));
$Loaded = array('yes', 'ready', 'It is nearly ready.');
check('a core is ready only where it says TRUE', eventCoreCoverageRow() === row('Event Core', 'core', 4, 'unable', '0.0.3', 'It is nearly ready.'), json_encode(eventCoreCoverageRow()));
$Loaded = array(FALSE, 'detached', 'Resources/Cores/eventCore.php is not installed.');
foreach (array('not installed', 'no version', NULL, array('0.0.3')) as $noVersion) {
  $Standing = array('detached', $noVersion, '');
  check('a core with '.json_encode($noVersion).' for a version shows none', field(eventCoreCoverageRow(), 'Version') === ''); }
$Standing = array('refused', "0.0.1\x1b[2J\n.5", ''); $Loaded = array(FALSE, 'refused', "It reports v0.0.1\x1b[2J\n& more.");
$printed = eventCoreCoverageRow();
check('what the core says reaches a row with no control character in it', preg_match('/[\x00-\x1F\x7F]/', implode('', array_map('strval', $printed))) === 0 && strpos($printed['Note'], 'It reports v0.0.1') === 0 && strpos($printed['Version'], '0.0.1') === 0, json_encode($printed));
standard(); unset($PartCategories['Event Core']);
check('a core that is given no place has none', field(eventCoreCoverageRow(), 'Category') === 0);
verifyGlobals();


// 5. Naming what is not watching, in one sentence.
check('each part that is detached, refused or unable is named with where it stands', coverageShortfall(array($scanCoreRow, row('ClamAV', 'pipeline', 1, 'detached', '', ''), $clamRow, row('Quarantine', 'file', 1, 'refused', '', ''), row('Event Core', 'core', 4, 'unable', '', ''))) === 'ClamAV is detached, Quarantine is refused, Event Core is unable.');
check('one part is a sentence too', coverageShortfall(array(row('ClamAV', 'pipeline', 1, 'detached', '', ''))) === 'ClamAV is detached.');
check('a part that is ready or off is not named, & nothing is said where none is', coverageShortfall(array($scanCoreRow, $clamRow, $quarantineRow, $eventRow)) === '' && coverageShortfall(array()) === '');
check('what is no list of rows names nothing', coverageShortfall(NULL) === '' && coverageShortfall('ClamAV is detached') === '' && coverageShortfall(array('text', array('Part' => 'Lost'), array('State' => 'unable'), 7)) === '');
check('a state HRProtect does not know names nothing', coverageShortfall(array(row('ClamAV', 'scanner', 1, 'Detached', '', ''), row('ClamAV', 'scanner', 1, 'missing', '', ''), row('ClamAV', 'scanner', 1, TRUE, '', ''), row('ClamAV', 'scanner', 1, 0, '', ''))) === '');
check('a name is made fit to print', preg_match('/[\x00-\x1F\x7F]/', coverageShortfall(array(row("Clam\x1b[2JAV\n", 'scanner', 1, 'unable', '', '')))) === 0);


// 6. Loading every pipeline that is no scanner, which --probe asks for.
standard();
$rows = array($scanCoreRow, $clamRow, $quarantineRow, $eventRow);
$loaded = loadCoverageRows($rows);
check('the quarantine is loaded, & its row says so', $LoadCalls === array('Quarantine') && $loaded === array($scanCoreRow, $clamRow, row('Quarantine', 'file', 1, 'ready', '0.0.3', $quarantineRow['Note'].' Its code loads.'), $eventRow), json_encode(array($LoadCalls, $loaded)));
check('the rows it was handed are as they were', $rows === array($scanCoreRow, $clamRow, $quarantineRow, $eventRow));
standard(); $Loads['Quarantine'] = array(FALSE, '');
$loaded = loadCoverageRows(array($scanCoreRow, $clamRow, $quarantineRow, $eventRow));
check('one that cannot be loaded is unable', $loaded === array($scanCoreRow, $clamRow, row('Quarantine', 'file', 1, 'unable', '0.0.3', 'Its code could not be loaded. The log says why.'), $eventRow), json_encode($loaded));
$Loads['Quarantine'] = array('loaded', 'operateOnQuarantine');
check('a pipeline is loaded only where the Engine says TRUE', field(loadCoverageRows(array($quarantineRow))[0], 'State') === 'unable');
standard(); $Loads['Quarantine'] = array(FALSE, '');
$offRow = row('Quarantine', 'file', 1, 'off', '0.0.3', 'config.php says every file a scan finds is reported & left where it is.');
check('one that is off is loaded as one that is ready is, & is unable where it cannot be', loadCoverageRows(array($offRow)) === array(row('Quarantine', 'file', 1, 'unable', '0.0.3', 'Its code could not be loaded. The log says why.')) && $LoadCalls === array('Quarantine'));
standard();
check('& says so where it can be', loadCoverageRows(array($offRow)) === array(row('Quarantine', 'file', 1, 'off', '0.0.3', $offRow['Note'].' Its code loads.')));
standard(); $Pipelines['Sweeper'] = array('Kind' => 'operation', 'Family' => 'Sweeper', 'Version' => '1.2');
$loaded = loadCoverageRows(array(row('Sweeper', 'operation', 0, 'ready', '1.2', ''), $quarantineRow));
check('every pipeline that is no scanner is loaded, in the order of the rows, & a note that was empty holds only that', $LoadCalls === array('Sweeper', 'Quarantine') && field($loaded[0], 'Note') === 'Its code loads.', json_encode(array($LoadCalls, $loaded)));
standard();
$notLoaded = array($scanCoreRow, $clamRow, row('Quarantine', 'file', 1, TRUE, '0.0.3', 'x'), row('Quarantine', 'file', 1, 'unable', '0.0.3', 'x'), row('Quarantine', 'pipeline', 1, 'detached', '', 'x'), row('Quarantine', 'pipeline', 1, 'refused', '', 'x'), $eventRow, row('Ghost', 'file', 0, 'ready', '1', ''), 'text', array('Part' => 'Quarantine', 'Kind' => 'file', 'State' => 'ready'));
check('a scanner, a part that is not installed or was refused, one whose state is no text, the Event Core & a row that is not whole are each passed over', loadCoverageRows($notLoaded) === $notLoaded && $LoadCalls === array(), json_encode($LoadCalls));
$Pipelines = NULL;
check('nothing is loaded where the Engine kept no list', loadCoverageRows(array($quarantineRow)) === array($quarantineRow) && $LoadCalls === array());
check('what is no list of rows comes back as no rows', loadCoverageRows(NULL) === array() && loadCoverageRows('rows') === array());
standard();
check('rows that were keyed by name come back in a list', loadCoverageRows(array('q' => $quarantineRow)) === array(row('Quarantine', 'file', 1, 'ready', '0.0.3', $quarantineRow['Note'].' Its code loads.')));


// 7. Handing every scanner a file, which --probe asks for.
standard();
$rows = array($scanCoreRow, $clamRow, $quarantineRow, $eventRow);
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows($rows);
check('each scanner that is ready or off is handed the file, by the name a scan would run it by, in the order of the rows', $ProbeCalls === array('scancore', 'clamav') && $PrepareCalls === 1, json_encode($ProbeCalls));
check('one that judged it keeps its state, & its row says it judged', $everyAsked === TRUE && $lockIsHeld === FALSE && $notes === array() && $probed === array(row('ScanCore', 'scanner', 1, 'ready', '0.0.2', $scanCoreRow['Note'].$judged), row('ClamAV', 'scanner', 1, 'off', '0.0.2', $clamRow['Note'].$judged), $quarantineRow, $eventRow), json_encode(array($everyAsked, $lockIsHeld, $notes, $probed)));
check('what the scanners were handed & what they wrote is taken away, the first before the second', $Removals === array($base.'/Stage', $base.'/Scratch') && $TestLog === array(), json_encode(array($Removals, $TestLog)));
check('the lock is given up, & its handle closed', lockIsFree() && !is_resource($HeldHandle));
check('the rows it was handed are as they were', $rows === array($scanCoreRow, $clamRow, $quarantineRow, $eventRow));
standard(); $Probes['scancore'] = array(TRUE, TRUE, 'infected'); $Probes['clamav'] = array(TRUE, TRUE, 'suspicious');
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow, $clamRow));
check('a scanner that called the file anything but clean has what it called it said', $everyAsked === TRUE && $probed === array(row('ScanCore', 'scanner', 1, 'ready', '0.0.2', $scanCoreRow['Note'].' It judged a file of this application\'s own, & called it infected.'), row('ClamAV', 'scanner', 1, 'off', '0.0.2', $clamRow['Note'].' It judged a file of this application\'s own, & called it suspicious.')), json_encode($probed));
standard(); $Probes['scancore'] = array(TRUE, FALSE, 'incomplete'); $Probes['clamav'] = array(TRUE, FALSE, '');
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow, $clamRow));
check('a scanner that could not judge it is unable, whatever it was, & what it said is said', $everyAsked === TRUE && $notes === array() && $probed === array(row('ScanCore', 'scanner', 1, 'unable', '0.0.2', 'It could not judge a file of this application\'s own, & called it incomplete.'), row('ClamAV', 'scanner', 1, 'unable', '0.0.2', 'It could not judge a file of this application\'s own, & said nothing of it.')), json_encode($probed));
standard(); $Probes['scancore'] = array(TRUE, 'yes', 'clean');
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow));
check('a scanner has judged only where that is TRUE', field($probed[0], 'State') === 'unable' && field($probed[0], 'Note') === 'It could not judge a file of this application\'s own, & called it clean.');
standard(); $Probes['scancore'] = array(TRUE, FALSE, "in\x1b[2Jcomplete\n");
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow));
check('what a scanner said is made fit to print', preg_match('/[\x00-\x1F\x7F]/', field($probed[0], 'Note')) === 0 && strpos(field($probed[0], 'Note'), '& called it in') !== FALSE);
standard(); $Probes['scancore'] = array(TRUE, TRUE, "cl\x1b[2Jean\n!");
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow));
check('whether or not it judged', preg_match('/[\x00-\x1F\x7F]/', field($probed[0], 'Note')) === 0 && strpos(field($probed[0], 'Note'), ', & called it cl') !== FALSE);
standard(); $Probes['scancore'] = array(FALSE, FALSE, '');
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow, $clamRow));
check('where the file could not be made the scanner keeps its row, a note says so, & not every scanner was asked', $everyAsked === FALSE && $lockIsHeld === FALSE && $notes === array('ScanCore was not handed a file to judge, because the file could not be made in the scan folder.') && $probed === array($scanCoreRow, row('ClamAV', 'scanner', 1, 'off', '0.0.2', $clamRow['Note'].$judged)) && $ProbeCalls === array('scancore', 'clamav'), json_encode(array($everyAsked, $notes, $probed)));
standard(); $Probes['clamav'] = array('made', TRUE, 'clean');
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow, $clamRow));
check('the file was made only where that is TRUE, & the last scanner counts as the first does', $everyAsked === FALSE && $notes === array('ClamAV was not handed a file to judge, because the file could not be made in the scan folder.') && $probed[1] === $clamRow);
// Which scanners are asked.
standard(); $Tools['ClamAV'] = array(FALSE, array('ClamAV'));
$unableRow = row('ScanCore', 'scanner', 1, 'unable', '0.0.2', 'x');
$asked = array($unableRow, row('ScanCore', 'scanner', 1, TRUE, '0.0.2', 'x'), row('ClamAV', 'scanner', 1, 'off', '0.0.2', 'x'), row('Lost', 'pipeline', 0, 'detached', '', 'x'), row('Old', 'pipeline', 0, 'refused', '1', 'x'), $quarantineRow, $eventRow, row('Ghost', 'scanner', 0, 'ready', '1', 'x'), 'text', array('Part' => 'ScanCore', 'Kind' => 'scanner', 'State' => 'ready'));
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows($asked);
check('a scanner that is unable, one whose state is no text, one without its tools, one the Engine did not keep, a part that is no scanner & a row that is not whole are not asked', $ProbeCalls === array() && $probed === $asked && $everyAsked === TRUE && $notes === array(), json_encode(array($ProbeCalls, $everyAsked)));
check('the scan folder is still made ready & cleared, & the lock given up', $PrepareCalls === 1 && $Removals === array($base.'/Stage', $base.'/Scratch') && lockIsFree());
standard(); $Providers['clamav'] = 'ClamAV-Daemon';
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow, $clamRow));
check('a scanner another pipeline provides is not asked, because the other would answer', $ProbeCalls === array('scancore') && $probed[1] === $clamRow && $everyAsked === TRUE);
standard(); $Pipelines['ClamAV']['Family'] = '';
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($clamRow));
check('nor is one that names no scanner', $ProbeCalls === array() && $probed === array($clamRow));
// What stops every scanner being asked.
standard(); $PrepareMode = 'held';
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow, $clamRow));
check('where the lock is held no scanner is asked, a note says why, & that the lock is held is handed back', $everyAsked === FALSE && $lockIsHeld === TRUE && $ProbeCalls === array() && $Removals === array() && $probed === array($scanCoreRow, $clamRow) && $notes === array('No scanner was handed a file to judge. '.$lockNotice), json_encode(array($everyAsked, $lockIsHeld, $notes)));
standard(); $PrepareMode = 'refuse';
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow, $clamRow));
check('where the scan folder cannot be made ready no scanner is asked, & the reason is the note', $everyAsked === FALSE && $lockIsHeld === FALSE && $ProbeCalls === array() && $Removals === array() && $probed === array($scanCoreRow, $clamRow) && $notes === array('No scanner was handed a file to judge. The folder '.$base.'/Quarantine is not root\'s alone.'), json_encode($notes));
standard(); $PrepareMode = 'refuse holding the lock';
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow));
check('a lock that was taken before the folder was refused is given up', $everyAsked === FALSE && $ProbeCalls === array() && $Removals === array() && lockIsFree() && !is_resource($HeldHandle) && $notes === array('No scanner was handed a file to judge. The scan folder at '.$base.'/Stage could not be made ready.'), json_encode($notes));
standard(); $RemovalFails = array($base.'/Stage');
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow));
check('what could not be taken away is a warning that names it, & the rest is still taken away', $TestLog === array('WARNING!!! What a scanner was handed or wrote in '.$base.'/Stage could not be removed. It is in use.') && $Removals === array($base.'/Stage', $base.'/Scratch') && $everyAsked === TRUE && lockIsFree(), json_encode($TestLog));
standard(); $RemovalFails = array($base.'/Scratch');
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow));
check('whichever of the two it is', $TestLog === array('WARNING!!! What a scanner was handed or wrote in '.$base.'/Scratch could not be removed. It is in use.'), json_encode($TestLog));
standard();
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(NULL);
check('what is no list of rows comes back as no rows, with the lock given up', $probed === array() && $everyAsked === TRUE && $ProbeCalls === array() && lockIsFree());


// 8. Every part, & whether coverage is whole. Nothing is run to look.
standard();
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('there is a row for each pipeline the contract accepts, in its order, one for the Event Core after them, one for the scan on a schedule & one for the check on a schedule last', $gathered === TRUE && $rows === array($scanCoreRow, $clamRow, $quarantineRow, $eventRow, $scheduleRow, $checkRow) && $ScheduleCalls === 1 && $CheckCalls === 1, json_encode($rows));
check('HRProtect as it is shipped is whole, & nothing more is said', $whole === TRUE && $notes === array() && $scannersAsked === FALSE);
check('nothing was loaded, no scanner was handed a file & the scan folder was not touched', $LoadCalls === array() && $ProbeCalls === array() && $PrepareCalls === 0 && $Removals === array() && $AcceptedCalls === 1 && $TestLog === array());
foreach (array(1, 'TRUE', 'yes', NULL, array(TRUE)) as $notTrue) {
  standard();
  list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage($notTrue);
  check('nothing is tried for '.json_encode($notTrue).', which is not TRUE', $gathered === TRUE && $LoadCalls === array() && $ProbeCalls === array() && $PrepareCalls === 0 && $scannersAsked === FALSE); }
// What is not whole.
standard(); unset($Pipelines['ClamAV']);
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('a part that is detached leaves coverage not whole, though nothing asks for it', $gathered === TRUE && $whole === FALSE && field($rows[1], 'State') === 'detached' && $notes === array(), json_encode(array($whole, $rows[1], $notes)));
configFor('Old', "<?php\n\$PipelineVersion = 'v0.0.1';\n");
standard(); $Accepted['Old'] = 'v0.0.2';
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('so does one that is refused, which is listed where the contract has it', $whole === FALSE && count($rows) === 7 && field($rows[3], 'Part') === 'Old' && field($rows[3], 'State') === 'refused' && field($rows[4], 'Part') === 'Event Core' && field($rows[5], 'Part') === 'Scheduled scan' && field($rows[6], 'Part') === 'Scheduled check', json_encode($rows));
standard(); $Tools['Quarantine'] = array(FALSE, array('Tar'));
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('& one that is unable', $whole === FALSE && field($rows[2], 'State') === 'unable' && $notes === array());
foreach (array('detached', 'refused', 'unable') as $state) {
  standard(); $Loaded = array(FALSE, $state, 'It said why.');
  list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
  check('the Event Core being '.$state.' leaves coverage not whole', $gathered === TRUE && $whole === FALSE && field($rows[3], 'State') === $state); }
standard(); $Loaded = array(FALSE, 'off', 'config.php has --Record Events-- as FALSE.'); $InfectedFileAction = 'report';
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('a part that is off does not, however many are', $whole === TRUE && field($rows[1], 'State') === 'off' && field($rows[2], 'State') === 'off' && field($rows[3], 'State') === 'off' && field($rows[4], 'State') === 'off' && $notes === array(), json_encode($rows));
// The scan on a schedule, from v0.0.7. It is a part like any other: expected where a path is set, & not watching where its timer is not.
foreach (array('detached', 'unable', 'refused') as $state) {
  standard(); $ScheduleRow['State'] = $state; $ScheduleRow['Note'] = 'Its timer is not as it should be.';
  list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
  check('a schedule that is '.$state.' leaves coverage not whole, & is named as not watching', $gathered === TRUE && $whole === FALSE && $rows[4] === $ScheduleRow && $notes === array() && coverageShortfall($rows) === 'Scheduled scan is '.$state.'.', json_encode(array($whole, coverageShortfall($rows)))); }
standard(); $ScheduleRow['State'] = 'ready'; $ScheduleRow['Note'] = 'It scans 2 path(s).';
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('one that is ready leaves it whole, as one that is off does', $whole === TRUE && $rows[4] === $ScheduleRow);
standard(); $ScheduleRow['State'] = 'ready';
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('--probe neither loads the schedule nor hands it a file, because trying it would be a scan of every path it names', $whole === TRUE && $rows[4] === $ScheduleRow && $LoadCalls === array('Quarantine') && $ProbeCalls === array('scancore', 'clamav') && $ScheduleCalls === 1, json_encode(array($LoadCalls, $ProbeCalls, $rows[4])));
standard(); $Accepted = array();
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('where the parts cannot be listed the schedule is not asked', $gathered === FALSE && $rows === array() && $ScheduleCalls === 0);
// The check on a schedule, from v0.0.8. It is a part like any other as well: off where its timer is not enabled, & not watching where that timer is enabled & not running.
foreach (array('detached', 'unable', 'refused') as $state) {
  standard(); $CheckRow['State'] = $state; $CheckRow['Note'] = 'Its timer is not as it should be.';
  list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
  check('a check on a schedule that is '.$state.' leaves coverage not whole, & is named as not watching', $gathered === TRUE && $whole === FALSE && $rows[5] === $CheckRow && $notes === array() && coverageShortfall($rows) === 'Scheduled check is '.$state.'.', json_encode(array($whole, coverageShortfall($rows)))); }
standard(); $CheckRow['State'] = 'ready'; $CheckRow['Note'] = 'It looks at every part without being asked.';
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('one that is ready leaves it whole, as one that is off does', $whole === TRUE && $rows[5] === $CheckRow && count($rows) === 6);
standard(); $CheckRow['State'] = 'ready';
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('--probe neither loads the check nor hands it a file, because it is no pipeline & no scanner', $whole === TRUE && $rows[5] === $CheckRow && $LoadCalls === array('Quarantine') && $ProbeCalls === array('scancore', 'clamav') && $CheckCalls === 1, json_encode(array($LoadCalls, $ProbeCalls, $rows[5])));
standard(); $Accepted = array();
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('where the parts cannot be listed the check is not asked either', $gathered === FALSE && $rows === array() && $CheckCalls === 0);
standard(); $Pipelines = NULL;
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('& neither is asked where the Pipeline Core is not loaded', $gathered === FALSE && $ScheduleCalls === 0 && $CheckCalls === 0);
// A scan that names no scanner must have one to run.
standard(); $DefaultVirusScanner = 'clamv';
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('with every scanner off coverage is not whole, & a note says what the default is', $whole === FALSE && $notes === array($noDefault.'clamv.') && field($rows[0], 'State') === 'off' && field($rows[1], 'State') === 'off', json_encode($notes));
standard(); $DefaultVirusScanner = " \t";
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('a default that is empty is said to be empty', $whole === FALSE && $notes === array($noDefault.'empty.'), json_encode($notes));
standard(); $DefaultVirusScanner = "Clam\x1b[2JAV\n!";
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('a default is made fit to print before it is said', $whole === FALSE && count($notes) === 1 && preg_match('/[\x00-\x1F\x7F]/', $notes[0]) === 0 && strpos($notes[0], $noDefault.'clam') === 0, json_encode($notes));
standard(); $DefaultVirusScanner = 'clamav'; $Tools['ClamAV'] = array(FALSE, array('ClamAV'));
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('a default scanner that is unable is no scanner that is ready', $whole === FALSE && $notes === array($noDefault.'clamav.') && field($rows[1], 'State') === 'unable');
standard(); $Pipelines = array('Quarantine' => $Pipelines['Quarantine']); $Accepted = array('Quarantine' => 'v0.0.3');
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('a contract that accepts no scanner has none ready, though every part it has is', $gathered === TRUE && $whole === FALSE && $rows === array($quarantineRow, $eventRow, $scheduleRow, $checkRow) && $notes === array($noDefault.'scancore.'), json_encode(array($rows, $notes)));
standard(); $DefaultVirusScanner = 'all'; $Tools['ScanCore'] = array(FALSE, array('PHP'));
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('one scanner that is ready is enough to have one, & another that is unable still leaves coverage not whole', $whole === FALSE && $notes === array() && field($rows[0], 'State') === 'unable' && field($rows[1], 'State') === 'ready', json_encode(array($whole, $notes)));
// Where the parts cannot be listed.
standard(); $Pipelines = NULL;
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('without the Engine\'s list of pipelines the parts are not listed, & nothing is asked of the contract or tried', $gathered === FALSE && $whole === FALSE && $rows === array() && $notes === array('The Pipeline Core is not loaded, so no pipeline can be run.') && $scannersAsked === FALSE && $AcceptedCalls === 0 && $EventLoads === 0 && $PrepareCalls === 0, json_encode(array($gathered, $notes)));
foreach (array(array(), NULL, 'ScanCore') as $noContract) {
  standard(); $Accepted = $noContract;
  list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
  check('with '.json_encode($noContract).' for the pipelines the contract accepts the parts are not listed', $gathered === FALSE && $whole === FALSE && $rows === array() && $notes === array('The contract accepts no pipeline, so there is no part to list.') && $scannersAsked === FALSE && $EventLoads === 0 && $PrepareCalls === 0 && $LoadCalls === array(), json_encode(array($gathered, $notes))); }
standard(); $Accepted = array(7 => 'v1');
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('a pipeline the contract names by a number is looked for by that name', $gathered === TRUE && field($rows[0], 'Part') === '7' && field($rows[0], 'State') === 'detached');


// 9. Every part, with each tried.
standard();
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('each scanner is handed the file & every other pipeline is loaded', $gathered === TRUE && $whole === TRUE && $scannersAsked === TRUE && $notes === array() && $ProbeCalls === array('scancore', 'clamav') && $LoadCalls === array('Quarantine') && $PrepareCalls === 1, json_encode(array($whole, $scannersAsked, $ProbeCalls, $LoadCalls)));
check('& each row says what came of it', $rows === array(row('ScanCore', 'scanner', 1, 'ready', '0.0.2', $scanCoreRow['Note'].$judged), row('ClamAV', 'scanner', 1, 'off', '0.0.2', $clamRow['Note'].$judged), row('Quarantine', 'file', 1, 'ready', '0.0.3', $quarantineRow['Note'].' Its code loads.'), $eventRow, $scheduleRow, $checkRow), json_encode($rows));
standard(); $Probes['clamav'] = array(TRUE, FALSE, 'incomplete');
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('a scanner that was off & cannot judge the file is unable, & coverage is not whole', $whole === FALSE && $scannersAsked === TRUE && field($rows[1], 'State') === 'unable' && field($rows[0], 'State') === 'ready' && $notes === array(), json_encode(array($whole, $rows[1])));
standard(); $Probes['scancore'] = array(TRUE, FALSE, '');
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('the default scanner being found unable leaves no scanner ready, & a note says so', $whole === FALSE && field($rows[0], 'State') === 'unable' && $notes === array($noDefault.'scancore.'), json_encode($notes));
standard(); $Loads['Quarantine'] = array(FALSE, '');
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('a quarantine that cannot be loaded is unable, & the scanners are still asked', $whole === FALSE && $scannersAsked === TRUE && field($rows[2], 'State') === 'unable' && $ProbeCalls === array('scancore', 'clamav'));
standard(); $PrepareMode = 'held';
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('where the lock is held coverage is whole by what was looked at, & no scanner is said to have been asked', $gathered === TRUE && $whole === TRUE && $scannersAsked === FALSE && $ProbeCalls === array() && $LoadCalls === array('Quarantine') && $notes === array('No scanner was handed a file to judge. '.$lockNotice) && $rows[0] === $scanCoreRow, json_encode(array($whole, $scannersAsked, $notes)));
standard(); $PrepareMode = 'held'; unset($Pipelines['ClamAV']);
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('& not whole where something was found wanting by looking', $whole === FALSE && $scannersAsked === FALSE);
standard(); $PrepareMode = 'refuse';
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('where the scan folder cannot be made ready coverage is not whole, because a scan could not start either', $gathered === TRUE && $whole === FALSE && $scannersAsked === FALSE && $notes === array('No scanner was handed a file to judge. The folder '.$base.'/Quarantine is not root\'s alone.') && $rows[0] === $scanCoreRow, json_encode(array($whole, $notes)));
standard(); $Probes['clamav'] = array(FALSE, FALSE, '');
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('nor where the file could not be made for one scanner', $whole === FALSE && $scannersAsked === FALSE && $notes === array('ClamAV was not handed a file to judge, because the file could not be made in the scan folder.') && field($rows[0], 'Note') === $scanCoreRow['Note'].$judged, json_encode(array($whole, $notes)));
standard(); $PrepareMode = 'refuse'; $DefaultVirusScanner = 'clamv';
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(TRUE);
check('what the scan folder said comes before what is said of the default', $notes === array('No scanner was handed a file to judge. The folder '.$base.'/Quarantine is not root\'s alone.', $noDefault.'clamv.'), json_encode($notes));


// 10. The command.
$shipped = PHP_EOL
  .'What is watching, as HRProtect 0.0.8 stands on this server.'.PHP_EOL
  .PHP_EOL
  .'  This machine'.PHP_EOL
  .'    ScanCore        scanner   ready     0.0.2     It is the default scanner.'.PHP_EOL
  .'    ClamAV          scanner   off       0.0.2     It is not the default scanner, so a scan runs it only where it is named, or with all.'.PHP_EOL
  .'    Quarantine      file      ready     0.0.3     A file a scan finds infected is quarantined.'.PHP_EOL
  .'    Scheduled scan  timer     off       -         No path is set in --Scheduled Scan Paths--, so no scan is scheduled.'.PHP_EOL
  .PHP_EOL
  .'  The blue team'.PHP_EOL
  .'    Event Core      core      ready     0.0.3     What is done & found is recorded.'.PHP_EOL
  .'    Scheduled check timer     off       -         Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it.'.PHP_EOL
  .PHP_EOL
  .'Every part that is switched on is ready.'.PHP_EOL
  .PHP_EOL
  .'  php protectCore.php --app-coverage --probe    Also hands each scanner a file to judge, & loads every other pipeline.'.PHP_EOL
  .PHP_EOL;
standard();
list ($status, $printed) = coverage('', FALSE);
check('HRProtect as it is shipped prints every part under what it works for, & exits 0', $status === 0 && $printed === $shipped, $status.' '.json_encode($printed));
check('that is logged as what it is, & is no warning', $TestLog === array('Op-Act: Coverage was asked for, & every part that is switched on is ready.') && $LoadCalls === array() && $ProbeCalls === array(), json_encode($TestLog));
// The document shows what is printed. What it shows is read out of it here, so the two cannot come apart.
$document = (string)file_get_contents($tree.'/Documentation/ABOUT_COVERAGE.txt');
$shown = '';
if (preg_match('/\nWhat is printed, as HRProtect is shipped, on a server that has ClamAV:\n(.*?)\nEach line is a part,/s', $document, $found) === 1) foreach (explode("\n", $found[1]) as $line) $shown .= (strpos($line, '  ') === 0 ? substr($line, 2) : $line).PHP_EOL;
// From v0.0.9 the versions the document shows are the ones this tree ships, & each is read out of the file that declares it.
// The parts above keep the versions they always had, so what is printed is printed once more with what the tree ships in their place.
$ships = shippedVersions($tree);
check('each version this tree ships is read out of the file that declares it', count($ships) === 5 && count(preg_grep('/^[0-9]+\.[0-9]+\.[0-9]+(r|ur)?$/', $ships)) === 5, json_encode($ships));
standard(); $EngineApplicationVersion = $ships['HRProtect']; $Standing = array('ready', $ships['Event Core'], '');
foreach (array('ScanCore', 'ClamAV', 'Quarantine') as $shippedPart) { $Pipelines[$shippedPart]['Version'] = $ships[$shippedPart]; $Accepted[$shippedPart] = 'v'.$ships[$shippedPart]; }
list ($status, $printedAsShipped) = coverage('', FALSE);
$EngineApplicationVersion = '0.0.8';
check('ABOUT_COVERAGE.txt shows exactly what is printed, with the versions this tree ships', $status === 0 && $shown !== '' && $shown === $printedAsShipped, json_encode(array($shown, $printedAsShipped)));
standard();
list ($status, $printed) = coverage('', TRUE);
check('with --probe each row says what came of trying it, & the last line is left out', $status === 0 && strpos($printed, 'ScanCore        scanner   ready     0.0.2     It is the default scanner. It judged a file of this application\'s own.'.PHP_EOL) !== FALSE && strpos($printed, 'A file a scan finds infected is quarantined. Its code loads.'.PHP_EOL) !== FALSE && strpos($printed, '--app-coverage --probe') === FALSE && substr($printed, -strlen(PHP_EOL.'Every part that is switched on is ready.'.PHP_EOL.PHP_EOL)) === PHP_EOL.'Every part that is switched on is ready.'.PHP_EOL.PHP_EOL, $status.' '.json_encode($printed));
check('& the log says it was asked for with --probe', $TestLog === array('Op-Act: Coverage was asked for with --probe, & every part that is switched on is ready.') && $ProbeCalls === array('scancore', 'clamav'), json_encode($TestLog));
foreach (array(1, 'TRUE', NULL) as $notTrue) {
  standard();
  list ($status, $printed) = coverage('', $notTrue);
  check('--probe was typed only where that is TRUE, & '.json_encode($notTrue).' is not', $status === 0 && $printed === $shipped && $ProbeCalls === array() && $TestLog === array('Op-Act: Coverage was asked for, & every part that is switched on is ready.')); }
// Not whole.
standard(); unset($Pipelines['ClamAV']); $Loaded = array(FALSE, 'unable', 'The folder the record is kept in is not root\'s alone.');
list ($status, $printed) = coverage('', FALSE);
check('coverage that is not whole exits 1 & names each part that is not watching', $status === 1 && strpos($printed, PHP_EOL.'Coverage is not whole. ClamAV is detached, Event Core is unable.'.PHP_EOL) !== FALSE && strpos($printed, 'Every part that is switched on is ready') === FALSE, $status.' '.json_encode($printed));
check('each such part is shown with its reason, & one with no version shows a dash', strpos($printed, '    ClamAV          pipeline  detached  -         Resources/Pipelines/ClamAV/pipelineConfig.php is not installed.'.PHP_EOL) !== FALSE && strpos($printed, '    Event Core      core      unable    0.0.3     The folder the record is kept in is not root\'s alone.'.PHP_EOL) !== FALSE, json_encode($printed));
check('& it is a warning in the log', $TestLog === array('WARNING!!! Coverage is not whole. ClamAV is detached, Event Core is unable.'), json_encode($TestLog));
standard(); $DefaultVirusScanner = 'clamv';
list ($status, $printed) = coverage('', FALSE);
check('with no scanner ready it exits 1, the note is printed below the parts & nothing is named', $status === 1 && strpos($printed, 'What is done & found is recorded.'.PHP_EOL.'    Scheduled check timer     off       -         '.$checkRow['Note'].PHP_EOL.PHP_EOL.'  '.$noDefault.'clamv.'.PHP_EOL.PHP_EOL.'Coverage is not whole.'.PHP_EOL.PHP_EOL.'  php protectCore.php --app-coverage --probe') !== FALSE, $status.' '.json_encode($printed));
check('& the warning holds the note', $TestLog === array('WARNING!!! Coverage is not whole. '.$noDefault.'clamv.'), json_encode($TestLog));
standard(); $DefaultVirusScanner = 'clamv'; unset($Pipelines['Quarantine']);
list ($status, $printed) = coverage('', FALSE);
check('where a part is named & a note was said the warning holds both, the part first', $status === 1 && count($TestLog) === 1 && strpos($TestLog[0], 'WARNING!!! Coverage is not whole. Quarantine is ') === 0 && substr($TestLog[0], -strlen(' '.$noDefault.'clamv.')) === ' '.$noDefault.'clamv.', json_encode($TestLog));
// --probe that could ask no scanner.
standard(); $PrepareMode = 'held';
list ($status, $printed) = coverage('', TRUE);
check('--probe that finds the lock held exits 3 where nothing was found wanting, & says what it could not learn', $status === 3 && strpos($printed, PHP_EOL.'  No scanner was handed a file to judge. '.$lockNotice.PHP_EOL.PHP_EOL.'Every part that is switched on is ready, by what could be learned without handing a scanner a file.'.PHP_EOL.PHP_EOL) !== FALSE && strpos($printed, 'ready.'.PHP_EOL.PHP_EOL) === FALSE, $status.' '.json_encode($printed));
check('& that is a warning, because nothing was learned of the scanners', $TestLog === array('WARNING!!! Coverage was asked for with --probe, & no scanner was handed a file. No scanner was handed a file to judge. '.$lockNotice), json_encode($TestLog));
standard(); $PrepareMode = 'held'; unset($Pipelines['ClamAV']);
list ($status, $printed) = coverage('', TRUE);
check('it exits 1 where something was found wanting by looking', $status === 1 && strpos($printed, 'Coverage is not whole. ClamAV is detached.') !== FALSE);
standard(); $PrepareMode = 'refuse';
list ($status, $printed) = coverage('', TRUE);
check('--probe that cannot make the scan folder ready exits 1, & says why', $status === 1 && strpos($printed, '  No scanner was handed a file to judge. The folder '.$base.'/Quarantine is not root\'s alone.'.PHP_EOL.PHP_EOL.'Coverage is not whole.'.PHP_EOL.PHP_EOL) !== FALSE && $TestLog === array('WARNING!!! Coverage is not whole. No scanner was handed a file to judge. The folder '.$base.'/Quarantine is not root\'s alone.'), $status.' '.json_encode(array($printed, $TestLog)));
standard(); $Probes['scancore'] = array(TRUE, FALSE, 'incomplete');
list ($status, $printed) = coverage('', TRUE);
check('--probe that finds a scanner cannot judge exits 1 & names it', $status === 1 && strpos($printed, 'Coverage is not whole. ScanCore is unable.') !== FALSE && strpos($printed, '    ScanCore        scanner   unable    0.0.2     It could not judge a file of this application\'s own, & called it incomplete.'.PHP_EOL) !== FALSE, $status.' '.json_encode($printed));
// Where the parts were not listed.
standard(); $Pipelines = NULL;
list ($status, $printed) = coverage('', FALSE);
check('where the parts cannot be listed it exits 2, says why & says where to look', $status === 2 && $printed === PHP_EOL.'What is watching could not be said. The Pipeline Core is not loaded, so no pipeline can be run.'.PHP_EOL.PHP_EOL.'  php protectCore.php -v    Says what is installed & what was refused.'.PHP_EOL.PHP_EOL && $TestLog === array('WARNING!!! What is watching could not be said. The Pipeline Core is not loaded, so no pipeline can be run.'), $status.' '.json_encode(array($printed, $TestLog)));
standard(); $Accepted = array();
list ($status, $printed) = coverage('', TRUE);
check('whichever reason it is', $status === 2 && strpos($printed, 'What is watching could not be said. The contract accepts no pipeline, so there is no part to list.') !== FALSE && $TestLog === array('WARNING!!! What is watching could not be said. The contract accepts no pipeline, so there is no part to list.'), json_encode($TestLog));
// A value.
foreach (array('probe', '--Probe.php', 'all', '0', "\x1b[2J") as $typed) {
  standard();
  list ($status, $printed) = coverage($typed, TRUE);
  check('a value typed after the command is refused: '.json_encode($typed), $status === 2 && $printed === PHP_EOL.'--app-coverage takes no value, & --probe is its only flag.'.PHP_EOL.PHP_EOL.'  php protectCore.php --app-coverage [--probe]'.PHP_EOL.PHP_EOL && $TestLog === array('WARNING!!! The command --app-coverage was refused, because it takes no value & one was typed.') && $AcceptedCalls === 0 && $EventLoads === 0 && $PrepareCalls === 0 && $ProbeCalls === array(), $status.' '.json_encode(array($printed, $TestLog))); }
foreach (array('', ' ', "\t\n", NULL) as $nothing) {
  standard();
  list ($status, $printed) = coverage($nothing, FALSE);
  check('nothing typed after it is no value: '.json_encode($nothing), $status === 0 && $printed === $shipped); }
// How the parts are laid out.
standard(); $Pipelines['Sweeper'] = array('Kind' => 'operation', 'Family' => 'Sweeper', 'Version' => '1.2'); $Accepted = array('Sweeper' => 'v1.2', 'Quarantine' => 'v0.0.3', 'ScanCore' => 'v0.0.2'); $PartCategories = array('ScanCore' => 3, 'Quarantine' => 9, 'Event Core' => 1);
list ($status, $printed) = coverage('', FALSE);
$laidOut = PHP_EOL.'What is watching, as HRProtect 0.0.8 stands on this server.'.PHP_EOL
  .PHP_EOL.'  This machine'.PHP_EOL.'    Event Core      core      ready     0.0.3     What is done & found is recorded.'.PHP_EOL.'    Scheduled scan  timer     off       -         No path is set in --Scheduled Scan Paths--, so no scan is scheduled.'.PHP_EOL
  .PHP_EOL.'  This network'.PHP_EOL.'    ScanCore        scanner   ready     0.0.2     It is the default scanner.'.PHP_EOL
  .PHP_EOL.'  The blue team'.PHP_EOL.'    Scheduled check timer     off       -         Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it.'.PHP_EOL
  .PHP_EOL.'  Not placed'.PHP_EOL.'    Sweeper         operation ready     1.2'.PHP_EOL.'    Quarantine      file      ready     0.0.3     A file a scan finds infected is quarantined.'.PHP_EOL
  .PHP_EOL.'Every part that is switched on is ready.'.PHP_EOL
  .PHP_EOL.'  php protectCore.php --app-coverage --probe    Also hands each scanner a file to judge, & loads every other pipeline.'.PHP_EOL.PHP_EOL;
check('the four things come in their order, one with no part is left out, & a part with no place or a place that is none of the four comes last', $status === 0 && $printed === $laidOut, json_encode($printed));
standard(); $ProtectionCategories = NULL;
list ($status, $printed) = coverage('', FALSE);
check('where the four things are no list every part is shown as not placed, in the order of the rows', $status === 0 && strpos($printed, 'stands on this server.'.PHP_EOL.PHP_EOL.'  Not placed'.PHP_EOL.'    ScanCore ') !== FALSE && strpos($printed, 'This machine') === FALSE && substr_count($printed, PHP_EOL.'    ') === 6, json_encode($printed));
verifyGlobals();
standard(); $ProtectionCategories[0] = 'Zero';
list ($status, $printed) = coverage('', FALSE);
check('nothing HRProtect names takes the place of not placed', strpos($printed, 'Zero') === FALSE && $printed === $shipped, json_encode($printed));
verifyGlobals();
standard(); $EngineApplicationVersion = "0.0.8\x1b[2J\n"; $ProtectionCategories[1] = "This\x1b[2J machine\n"; $Standing = array('refused', '0.0.1', ''); $Loaded = array(FALSE, 'refused', "It reports v0.0.1\x1b[2J & more.");
list ($status, $printed) = coverage('', FALSE);
check('nothing is printed or logged with a control character in it but the ends of its lines', $status === 1 && preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $printed) === 0 && preg_match('/[\x00-\x1F\x7F]/', implode('', $TestLog)) === 0 && substr_count($printed, "\n") === substr_count($shipped, "\n"), json_encode(array($printed, $TestLog)));
verifyGlobals(); $EngineApplicationVersion = '0.0.8';


// 10b. Printing the parts, by the function the command hands them to. It is handed rows no check could make gatherCoverage() hand it.
function partsPrinted($rows) { ob_start(); $count = printCoverageParts($rows); $printed = (string)ob_get_clean(); return array($count, $printed); }
// One line of a part, as the document shows one: the part in fifteen columns, its kind, its state & its version in nine each, & its note.
function partLine($part, $kind, $state, $version, $note) { return rtrim(sprintf('    %-15s %-9s %-9s %-9s %s', $part, $kind, $state, $version, $note)).PHP_EOL; }
verifyGlobals(); standard();
$machineLines = PHP_EOL.'  This machine'.PHP_EOL.partLine('ScanCore', 'scanner', 'ready', '0.0.2', 'It is the default scanner.').partLine('ClamAV', 'scanner', 'off', '0.0.2', $clamRow['Note']).partLine('Quarantine', 'file', 'ready', '0.0.3', 'A file a scan finds infected is quarantined.');
$teamLines = PHP_EOL.'  The blue team'.PHP_EOL.partLine('Event Core', 'core', 'ready', '0.0.3', 'What is done & found is recorded.');
list ($count, $printed) = partsPrinted(array($scanCoreRow, $clamRow, $quarantineRow, $eventRow));
check('each part is printed under what it works for, & the parts that were printed are counted', $count === 4 && $printed === $machineLines.$teamLines, json_encode(array($count, $printed)));
$scheduleLine = partLine('Scheduled scan', 'timer', 'off', '-', $scheduleRow['Note']);
list ($count, $printed) = partsPrinted(array($scanCoreRow, $clamRow, $quarantineRow, $eventRow, $scheduleRow));
check('the scan on a schedule is printed with the parts that work for this machine, though its row comes last, & shows a dash for a version', $count === 5 && $printed === $machineLines.$scheduleLine.$teamLines && strpos($shipped, $machineLines.$scheduleLine.$teamLines) !== FALSE, json_encode(array($count, $printed)));
list ($count, $printed) = partsPrinted(array('first' => $eventRow, 'text', array('Part' => 'Lost', 'Kind' => 'file', 'Category' => 1, 'State' => 'ready', 'Version' => '1'), NULL, 'last' => $scanCoreRow));
check('a row that is not whole is passed over & is not counted, & rows keyed by name are printed as any are', $count === 2 && $printed === PHP_EOL.'  This machine'.PHP_EOL.partLine('ScanCore', 'scanner', 'ready', '0.0.2', 'It is the default scanner.').$teamLines, json_encode(array($count, $printed)));
check('with no row nothing is printed', partsPrinted(array()) === array(0, '') && partsPrinted(NULL) === array(0, '') && partsPrinted('rows') === array(0, ''));
list ($count, $printed) = partsPrinted(array(row('A', 'file', '4', 'ready', '1', ''), row('B', 'file', 'four', 'ready', '', 'n'), row('C', 'file', 4.9, 'off', '2', ''), row('D', 'file', 5, 'ready', '3', '')));
check('a place is read as a whole number, a part with no version shows a dash, & what is placed under none of the four is not placed', $count === 4 && $printed === PHP_EOL.'  The blue team'.PHP_EOL.partLine('A', 'file', 'ready', '1', '').partLine('C', 'file', 'off', '2', '').PHP_EOL.'  Not placed'.PHP_EOL.partLine('B', 'file', 'ready', '-', 'n').partLine('D', 'file', 'ready', '3', ''), json_encode($printed));
$hostile = row("Scan\nCore\x1b[2J", "scan\nner", 1, "rea\ndy\x07", "0.0\n.2", "It is\x1b[2J the\ndefault.");
list ($count, $printed) = partsPrinted(array($hostile));
check('a row that holds a line break or an escape is printed as one line of text', $count === 1 && $printed === PHP_EOL.'  This machine'.PHP_EOL.partLine('Scan?Core?[2J', 'scan?ner', 'rea?dy?', '0.0?.2', 'It is?[2J the?default.'), json_encode($printed));
$ProtectionCategories[4] = "The blue\x1b[2J team\n";
list ($count, $printed) = partsPrinted(array($eventRow));
check('& so is the name of what a part works for', $printed === PHP_EOL.'  The blue?[2J team?'.PHP_EOL.partLine('Event Core', 'core', 'ready', '0.0.3', 'What is done & found is recorded.'), json_encode($printed));
verifyGlobals();


// 10c. Text that is long. The kernel's printableText() cuts text at 1000 bytes & ends it with three dots, & every piece of a row, of a note
// & of a line goes through it, so nothing a file, config.php or a scanner says reaches a report, the terminal or the log longer than that.
function cutOf($text) { return substr($text, 0, 1000).'...'; }
$long = str_repeat('9', 1500);
$longName = str_repeat('P', 1500);
configFor('Longer', "<?php\n\$PipelineVersion = 'v".$long."';\n");
standard();
check('a version read out of a file is cut, & so is the version the contract accepts', pipelineCoverageRow('Longer', 'v'.str_repeat('8', 1500)) === row('Longer', 'pipeline', 0, 'refused', cutOf($long), 'It reports v'.cutOf($long).' & the contract accepts v'.cutOf(str_repeat('8', 1500)).'.'), json_encode(strlen(field(pipelineCoverageRow('Longer', 'v'.str_repeat('8', 1500)), 'Note'))));
check('the name of a pipeline is cut, in its row & in its note', pipelineCoverageRow($longName, 'v1') === row(cutOf($longName), 'pipeline', 0, 'detached', '', 'Resources/Pipelines/'.cutOf($longName).'/pipelineConfig.php is not installed.'), json_encode(strlen(field(pipelineCoverageRow($longName, 'v1'), 'Note'))));
standard(); $Pipelines['Longer'] = array('Kind' => str_repeat('k', 1500), 'Family' => 'longer', 'Version' => $long);
check('the kind & the version a record holds are cut', pipelineCoverageRow('Longer', 'v1') === row('Longer', cutOf(str_repeat('k', 1500)), 0, 'ready', cutOf($long), ''), json_encode(array_map('strlen', array_map('strval', pipelineCoverageRow('Longer', 'v1')))));
standard(); $Tools['ScanCore'] = array(FALSE, array(str_repeat('t', 1500)));
check('the tools that are missing are cut', field(pipelineCoverageRow('ScanCore', 'v0.0.2'), 'Note') === 'It cannot run without '.cutOf(str_repeat('t', 1500)).', which this server does not have. Run  --setup --check-depends .');
standard(); $Pipelines['ClamAV']['Family'] = str_repeat('F', 1500); $Providers[str_repeat('f', 1500)] = 'ClamAV-Daemon';
check('the name of a scanner another pipeline provides is cut', field(pipelineCoverageRow('ClamAV', 'v0.0.2'), 'Note') === 'Another pipeline provides the '.cutOf(str_repeat('f', 1500)).' scanner & the Engine runs that one, so no scan runs this one.');
standard(); $Standing = array('refused', $long, ''); $Loaded = array(FALSE, 'refused', str_repeat('n', 1500));
check('the version & the notice of the Event Core are cut', eventCoreCoverageRow() === row('Event Core', 'core', 4, 'refused', cutOf($long), cutOf(str_repeat('n', 1500))), json_encode(array_map('strlen', array_map('strval', eventCoreCoverageRow()))));
standard(); $Probes['scancore'] = array(TRUE, FALSE, str_repeat('v', 1500)); $Probes['clamav'] = array(TRUE, TRUE, str_repeat('w', 1500));
list ($everyAsked, $lockIsHeld, $probed, $notes) = probeCoverageRows(array($scanCoreRow, $clamRow));
check('what a scanner said of the file is cut, whether or not it judged', field($probed[0], 'Note') === 'It could not judge a file of this application\'s own, & called it '.cutOf(str_repeat('v', 1500)).'.' && field($probed[1], 'Note') === $clamRow['Note'].' It judged a file of this application\'s own, & called it '.cutOf(str_repeat('w', 1500)).'.', json_encode(array(strlen(field($probed[0], 'Note')), strlen(field($probed[1], 'Note')))));
standard(); $DefaultVirusScanner = str_repeat('D', 1500);
list ($gathered, $whole, $rows, $notes, $scannersAsked) = gatherCoverage(FALSE);
check('a default scanner that is long is cut where it is said', $notes === array($noDefault.cutOf(str_repeat('d', 1500)).'.'), json_encode(array_map('strlen', $notes)));
check('the name of a part is cut where it is named as not watching', coverageShortfall(array(row($longName, 'scanner', 1, 'unable', '', ''))) === cutOf($longName).' is unable.');
verifyGlobals(); $ProtectionCategories[1] = str_repeat('c', 1500);
list ($count, $printed) = partsPrinted(array(row(str_repeat('a', 1500), str_repeat('b', 1500), 1, str_repeat('s', 1500), str_repeat('v', 1500), str_repeat('n', 1500))));
check('every piece of a line is cut, & so is the name of what the part works for', $count === 1 && $printed === PHP_EOL.'  '.cutOf(str_repeat('c', 1500)).PHP_EOL.'    '.cutOf(str_repeat('a', 1500)).' '.cutOf(str_repeat('b', 1500)).' '.cutOf(str_repeat('s', 1500)).' '.cutOf(str_repeat('v', 1500)).' '.cutOf(str_repeat('n', 1500)).PHP_EOL, json_encode(strlen($printed)));
verifyGlobals();
standard(); $PrepareMode = 'refuse'; $RefusalNotice = "The folder\x1b[2J of a scan\nis ".str_repeat('n', 1500); $EngineApplicationVersion = $long;
list ($status, $printed) = coverage('', TRUE);
$saidNote = cutOf('No scanner was handed a file to judge. The folder?[2J of a scan?is '.str_repeat('n', 1500));
check('a note that is long & holds a line break is printed as one line that is cut, & is logged the same', $status === 1 && strpos($printed, PHP_EOL.'  '.$saidNote.PHP_EOL.PHP_EOL.'Coverage is not whole.'.PHP_EOL) !== FALSE && $TestLog === array('WARNING!!! Coverage is not whole. '.$saidNote) && preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $printed) === 0, json_encode(array($status, strlen($printed), $TestLog)));
check('the version in the first line is cut', strpos($printed, PHP_EOL.'What is watching, as HRProtect '.cutOf($long).' stands on this server.'.PHP_EOL) === 0);
standard(); $EngineApplicationVersion = '0.0.8';


// 11. The help. It is the Engine's to print, & what it prints of HRProtect is this.
$help = applicationHelpInfo();
$arguments = implode("\n", field($help, 'Arguments'));
$sections = field($help, 'Sections');
check('the help lists the command & its flag', strpos($arguments, '  --app-coverage              Say which parts of HRProtect are watching, & which are not. Root only.') !== FALSE && strpos($arguments, '--probe after it also hands each scanner a file to judge.') !== FALSE);
check('& the command a timer runs, from v0.0.8, with what writes the timer', strpos($arguments, "\n".'  --app-coverage-scheduled    Look at each part as its timer does, & say which stopped watching since. Root only.'."\n".'                              --setup --install-service writes the timer, & systemctl enables it.') !== FALSE, $arguments);
check('& that the command a timer runs exits with three of the four', is_array($sections) && isset($sections['Coverage exit status']) && end($sections['Coverage exit status']) === '                              --app-coverage-scheduled exits with 0, 1 or 2, as these say, & never with 3.');
check('& what each exit status of it means', is_array($sections) && isset($sections['Coverage exit status']) && count($sections['Coverage exit status']) === 5 && preg_match('/^  0 /', $sections['Coverage exit status'][0]) === 1 && preg_match('/^  1 /', $sections['Coverage exit status'][1]) === 1 && preg_match('/^  2 /', $sections['Coverage exit status'][2]) === 1 && preg_match('/^  3 /', $sections['Coverage exit status'][3]) === 1);
check('& the document that describes it, which the tree holds', is_array($sections) && isset($sections['Documentation']) && count(preg_grep('#^  Documentation/ABOUT_COVERAGE\.txt #', $sections['Documentation'])) === 1 && is_file($tree.'/Documentation/ABOUT_COVERAGE.txt'));
$missing = array();
foreach ((is_array($sections) && isset($sections['Documentation'])) ? $sections['Documentation'] : array() as $line) if (preg_match('#^  (Documentation/[A-Za-z0-9_.]+)#', $line, $found) === 1 && !is_file($tree.'/'.$found[1])) $missing[] = $found[1];
check('every document the help names is in the tree', $missing === array(), json_encode($missing));

finish('test_hrprotect_coverage');
