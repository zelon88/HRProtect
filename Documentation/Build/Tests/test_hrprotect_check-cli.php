<?php
// HRProtect v1.0.1 on the HRProprietary Engine v5.1.7. The unit suite of a check of coverage on a schedule in protectCore.php:
// where the check is said to stand, what a check writes down & what it believes of what was written, which parts it says
// stopped watching, the warning & the event of each, & what --app-coverage-scheduled prints & exits with.
//
//   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_hrprotect_check-cli.php /path/to/HRProtect
//
// The eight functions v0.0.8 added are the tree's own, lifted as the tree has them, with coverageShortfall() & printCoverageParts(),
// the Engine's claimPrivateFolder(), which was this application's until v0.0.9, & the kernel's functions that read & write a small file
// without following anything.
// What gatherCoverage() would say is what a check set here, because Documentation/Build/Tests/test_hrprotect_coverage-cli.php holds that function to what it says,
// & Documentation/Build/Tests/test_hrprotect_detach-cli.php runs the command with everything of coverage real. systemd is not running where this runs, & nothing
// here asks it anything: the Engine's applicationTimerState() is a stand-in that answers what a check set & keeps what it was asked.
// An event is handed to a stand-in that keeps it, & that keeps what coverage.state held at that moment, which is how the order
// of the two is seen. Documentation/Build/Tests/test_hrprotect_events-cli.php has the Event Core itself keep an event of each kind.
// Every file is beneath the scratch folder. The suite removes nothing. Where a check needs the record gone it is set aside.
// The kernel's writeFileWithoutFollowing() renames a file it finished & removes one it could not finish, which is what is under test.
// The clock of the suite is UTC, so that the two documents it holds to what is printed can show a time.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

// The library is the Engine's own, from v0.0.9, & it is the one the tree under test carries, so a suite is held to the Engine it tests.
$treeNamed = isset($argv[1]) ? (string)$argv[1] : '';
if ($treeNamed === '' or !is_file($treeNamed.'/Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Name the tree of HRProtect to test, from the filesystem root. See Documentation/Build/Tests/README_HRPROTECT.txt.'.PHP_EOL); exit(64); }
require $treeNamed.'/Documentation/Build/Tests/testlib-cli.php';

$tree = testTree($treeNamed);
requireContainment();
date_default_timezone_set('UTC');

// What the kernel, the Engine & protectCore.php would have set before any of these functions ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$RunningAsRoot = TRUE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$EngineApplicationVersion = '0.0.8';
$ProtectionCategories = array(1 => 'This machine', 2 => 'This server', 3 => 'This network', 4 => 'The blue team');
$PartCategories = array('ScanCore' => 1, 'ClamAV' => 1, 'Quarantine' => 1, 'Event Core' => 4, 'Scheduled scan' => 1, 'Scheduled check' => 4);
$base = makeFolder(scratchPath('check'), 0755);
$ScanWorkLoc = makeFolder($base.'/Scans', 0700);
$CoverageStateFile = $ScanWorkLoc.'/coverage.state';

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'printableText', 'pathIsTrustedByRoot', 'findAccountDatabaseEntry', 'identifyRunningAccount', 'folderIsHeldForRoot', 'writeFileWithoutFollowing', 'readFileWithoutFollowing', 'temporaryPathBeside'), array('rename', 'unlink'));
liftFunctions($tree.'/Resources/Engine/engine.php', array('claimPrivateFolder'), array());
liftFunctions($tree.'/protectCore.php', array('checkCoverageRow', 'coveragePartIsRecordable', 'saveCoverageRecord', 'readCoverageRecord', 'coverageChanges', 'noteCoverageChange', 'noteCoverageBaseline', 'coverageShortfall', 'printCoverageParts', 'runScheduledCoverageCommand'), array());

// The stand-ins. Each answers what a check set, & keeps what it was asked.
function engineApplicationSlug() { return 'hrprotect'; }
function engineApplicationEntryPoint() { return 'protectCore.php'; }
// An event is kept here, with what coverage.state held as it was handed over.
$EventFacts = $RecordAtEvent = array(); $EventAnswer = TRUE;
function noteEvent($eventFacts) { global $EventFacts, $RecordAtEvent, $EventAnswer, $CoverageStateFile; $EventFacts[] = $eventFacts; $RecordAtEvent[] = is_file($CoverageStateFile) ? (string)file_get_contents($CoverageStateFile) : 'no record'; return $EventAnswer; }
// What gatherCoverage() says, which is the five things it returns, & what it was asked.
$Gathered = array(); $GatherCalls = array();
function gatherCoverage($probeParts) { global $Gathered, $GatherCalls; $GatherCalls[] = $probeParts; return $Gathered; }

// The time every example here is from: December 3, 2026, 7:00 pm, in UTC.
$then = gmmktime(19, 0, 0, 12, 3, 2026);
$thenText = 'December 3, 2026, 7:00 pm';
$states = array('ready', 'off', 'detached', 'refused', 'unable');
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
// One row, as gatherCoverage() makes one.
function row($part, $kind, $category, $state, $version, $note) { return array('Part' => $part, 'Kind' => $kind, 'Category' => $category, 'State' => $state, 'Version' => $version, 'Note' => $note); }
// The rows of HRProtect as it is shipped, in the order gatherCoverage() lists them, with whatever a check changes. A part a check names NULL is left out.
$offNote = 'Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it.';
function rows($changes = array()) {
  global $offNote;
  $rows = array(
    'ScanCore' => row('ScanCore', 'scanner', 1, 'ready', '0.0.2', 'It is the default scanner.'),
    'ClamAV' => row('ClamAV', 'scanner', 1, 'off', '0.0.2', 'It is not the default scanner, so a scan runs it only where it is named, or with all.'),
    'Quarantine' => row('Quarantine', 'file', 1, 'ready', '0.0.3', 'A file a scan finds infected is quarantined.'),
    'Event Core' => row('Event Core', 'core', 4, 'ready', '0.0.3', 'What is done & found is recorded.'),
    'Scheduled scan' => row('Scheduled scan', 'timer', 1, 'off', '', 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled.'),
    'Scheduled check' => row('Scheduled check', 'timer', 4, 'off', '', $offNote));
  foreach ($changes as $part => $change) $rows[$part] = ($change === NULL) ? NULL : array_merge(isset($rows[$part]) ? $rows[$part] : row($part, 'pipeline', 0, 'ready', '', ''), $change);
  return array_values(array_filter($rows, 'is_array')); }
// The parts of some rows, as a record holds them.
function partsOf($rows) { $parts = array(); foreach ($rows as $row) $parts[] = array('Part' => $row['Part'], 'State' => $row['State']); return $parts; }
// The same, as readCoverageRecord() hands them back: the state of each keyed by its name.
function statesOf($rows) { $parts = array(); foreach ($rows as $row) $parts[$row['Part']] = $row['State']; return $parts; }
// Writes coverage.state as a check asks, & takes it away. What was there is set aside, & nothing is removed.
function writeRecord($text) { global $CoverageStateFile; noRecord(); return writeScratchFile($CoverageStateFile, $text, 0600); }
function recordOf($parts, $checkedAt, $whole) { return writeRecord(json_encode(array('Record' => 1, 'CheckedAt' => $checkedAt, 'Whole' => $whole, 'Parts' => $parts)).PHP_EOL); }
function noRecord() { global $CoverageStateFile; clearstatcache(TRUE); if (file_exists($CoverageStateFile) or is_link($CoverageStateFile)) setAside($CoverageStateFile); }
function recordNow() { global $CoverageStateFile; clearstatcache(TRUE); return is_file($CoverageStateFile) ? json_decode((string)file_get_contents($CoverageStateFile), TRUE) : NULL; }
// Begins the lists of what was logged, kept & asked again.
function quietly() { global $TestLog, $EventFacts, $RecordAtEvent, $GatherCalls, $TimerCalls; $TestLog = $EventFacts = $RecordAtEvent = $GatherCalls = $TimerCalls = array(); }
// Runs a function & hands back what it returned & what it printed.
function printing($callable) { $arguments = func_get_args(); array_shift($arguments); ob_start(); $returned = call_user_func_array($callable, $arguments); $printed = (string)ob_get_clean(); return array($returned, $printed); }
$unbelieved = 'What the last check wrote down is not what a check writes, so none of it was believed.';
$noneWritten = 'No check on a schedule has written down what it saw.';


// 1. What may be written down. The writer & the reader both ask this, so nothing is written that would not be believed.
$allStates = TRUE; foreach ($states as $state) if (coveragePartIsRecordable('ScanCore', $state) !== TRUE) $allStates = FALSE;
check('a part may stand in any of the five states gatherCoverage() names', $allStates === TRUE);
$allNames = TRUE; foreach (array('ScanCore', 'Event Core', 'Scheduled check', 'a', '0', '123', 'Caf'."\xc3\xa9", str_repeat('a', 1000)) as $name) if (coveragePartIsRecordable($name, 'ready') !== TRUE) $allNames = FALSE;
check('a name is any text printableText() would not change: a word, two words, a number, a letter outside ASCII, 1000 bytes', $allNames === TRUE);
$noNames = TRUE; foreach (array('', "Scan\nCore", "Scan\x1b[2JCore", "Scan\x7f", "Caf\xe9", "\xc2\x85", str_repeat('a', 1001), 0, 123, NULL, TRUE, array('ScanCore'), 1.5) as $name) if (coveragePartIsRecordable($name, 'ready') !== FALSE) $noNames = FALSE;
check('nothing, text with a control character, text that is not UTF-8, text of 1001 bytes & what is not text is no name', $noNames === TRUE);
$noStates = TRUE; foreach (array('unlisted', 'Ready', 'ready ', '', 'on', NULL, 0, 1, TRUE, FALSE, array('ready')) as $state) if (coveragePartIsRecordable('ScanCore', $state) !== FALSE) $noStates = FALSE;
check('unlisted, a state written otherwise, nothing & what is not text is no state', $noStates === TRUE);


// 2. What a check writes down.
noRecord(); quietly();
$before = time(); $saved = saveCoverageRecord(rows(), TRUE); $after = time();
$held = recordNow();
check('a check writes down what it saw, & says that it did', $saved === array(TRUE, '') && is_array($held), json_encode($saved));
check('it is the number 1, when the check looked, whether coverage was whole & the parts, & nothing else', is_array($held) && array_keys($held) === array('Record', 'CheckedAt', 'Whole', 'Parts') && $held['Record'] === 1 && is_int($held['CheckedAt']) && $held['CheckedAt'] >= $before && $held['CheckedAt'] <= $after && $held['Whole'] === TRUE, json_encode($held));
check('each part is its name & its state, in the order of the rows, & nothing of why', field($held, 'Parts') === partsOf(rows()), json_encode(field($held, 'Parts')));
check('the file is one line, root\'s alone to read', substr((string)file_get_contents($CoverageStateFile), -1) === PHP_EOL && substr_count((string)file_get_contents($CoverageStateFile), PHP_EOL) === 1 && (fileperms($CoverageStateFile) & 0777) === 0600);
check('nothing is logged & no event is kept for writing it', $TestLog === array() && $EventFacts === array());
foreach (array(FALSE, 1, 'TRUE', NULL) as $notTrue) { saveCoverageRecord(rows(), $notTrue); check('coverage that is '.json_encode($notTrue).' is written down as not whole', field(recordNow(), 'Whole') === FALSE); }
saveCoverageRecord(array(row('Alpha', 'scanner', 1, 'ready', '', ''), 'ready', NULL, array('Part' => 'Beta'), array('State' => 'off'), row("Gam\nma", 'scanner', 1, 'ready', '', ''), row('Delta', 'scanner', 1, 'unlisted', '', ''), row('Alpha', 'scanner', 1, 'unable', '', ''), row('Epsilon', 'file', 0, 'unable', '', '')), TRUE);
check('a row that is not whole, one that is not fit to be written down & the second of two with one name are each left out', field(recordNow(), 'Parts') === array(array('Part' => 'Alpha', 'State' => 'ready'), array('Part' => 'Epsilon', 'State' => 'unable')), json_encode(field(recordNow(), 'Parts')));
foreach (array(array(), NULL, 'rows') as $noRows) { $saved = saveCoverageRecord($noRows, TRUE); check('rows that are '.json_encode($noRows).' are written down as no part', $saved[0] === TRUE && field(recordNow(), 'Parts') === array()); }
// A record is 65536 bytes at most, with its line break. The rows are made to the byte.
function rowsOfLength($wanted) {
  $rows = array(); for ($number = 0; $number < 66; $number++) $rows[] = row(sprintf('part-%03d-', $number).str_repeat('x', 960), 'pipeline', 1, 'ready', '', '');
  $length = strlen(json_encode(array('Record' => 1, 'CheckedAt' => time(), 'Whole' => TRUE, 'Parts' => partsOf($rows))));
  $rows[65]['Part'] = ($wanted >= $length) ? $rows[65]['Part'].str_repeat('x', $wanted - $length) : substr($rows[65]['Part'], 0, strlen($rows[65]['Part']) + $wanted - $length);
  return $rows; }
recordOf(partsOf(rows()), $then, TRUE);
$saved = saveCoverageRecord(rowsOfLength(65535), TRUE);
check('a record of 65536 bytes with its line break is written', $saved === array(TRUE, '') && filesize($CoverageStateFile) === 65536, json_encode(array($saved, filesize($CoverageStateFile))));
check('& is read back whole', readCoverageRecord()[0] === TRUE && count(readCoverageRecord()[1]['Parts']) === 66);
recordOf(partsOf(rows()), $then, TRUE);
$saved = saveCoverageRecord(rowsOfLength(65536), TRUE);
check('one byte more is not, because it could not be read back', $saved === array(FALSE, 'What the check of coverage saw is more than a record holds.'), json_encode($saved));
check('& what the last check wrote down is still there', field(recordNow(), 'CheckedAt') === $then && field(recordNow(), 'Parts') === partsOf(rows()));
// A scan folder that is not root's alone is written to by nothing.
chmod($ScanWorkLoc, 0750); clearstatcache(TRUE);
$saved = saveCoverageRecord(rows(array('ScanCore' => array('State' => 'unable'))), FALSE);
check('nothing is written into a scan folder another account can open', $saved === array(FALSE, $ScanWorkLoc.' can be opened by an account other than root. Run -fp as root.') && field(recordNow(), 'Parts') === partsOf(rows()), json_encode($saved));
chmod($ScanWorkLoc, 0700); clearstatcache(TRUE);
$RunningAsRoot = FALSE;
$saved = saveCoverageRecord(rows(array('ScanCore' => array('State' => 'unable'))), FALSE);
check('or by an account that is not root', $saved === array(FALSE, 'Only root keeps a folder to itself.') && field(recordNow(), 'Parts') === partsOf(rows()), json_encode($saved));
$RunningAsRoot = TRUE;
// A link where the record goes is replaced, & is not written through.
noRecord(); $elsewhere = writeScratchFile($base.'/elsewhere.txt', 'not a record', 0600); symlink($elsewhere, $CoverageStateFile);
$saved = saveCoverageRecord(rows(), TRUE); clearstatcache(TRUE);
check('a link where the record goes is replaced by the record, & what it led to is left as it was', $saved === array(TRUE, '') && !is_link($CoverageStateFile) && file_get_contents($elsewhere) === 'not a record' && field(recordNow(), 'Parts') === partsOf(rows()));


// 3. Reading it back. A record is believed only where it is what a check writes.
recordOf(partsOf(rows()), $then, TRUE);
check('what a check wrote is read back as when it looked, whether coverage was whole & the state of each part by its name', readCoverageRecord() === array(TRUE, array('CheckedAt' => $then, 'Whole' => TRUE, 'Parts' => statesOf(rows())), ''), json_encode(readCoverageRecord()));
recordOf(partsOf(rows(array('ClamAV' => array('State' => 'detached')))), 1, FALSE);
check('& so is one of coverage that was not whole, from the first second there was', readCoverageRecord() === array(TRUE, array('CheckedAt' => 1, 'Whole' => FALSE, 'Parts' => statesOf(rows(array('ClamAV' => array('State' => 'detached'))))), ''));
recordOf(array(), $then, TRUE);
check('a record of no part is a record', readCoverageRecord() === array(TRUE, array('CheckedAt' => $then, 'Whole' => TRUE, 'Parts' => array()), ''));
recordOf(array(array('Part' => '0', 'State' => 'ready'), array('Part' => '123', 'State' => 'off')), $then, TRUE);
check('a part whose name is a number is read back by that name', readCoverageRecord()[0] === TRUE && readCoverageRecord()[1]['Parts'] == array('0' => 'ready', '123' => 'off') && count(readCoverageRecord()[1]['Parts']) === 2);
noRecord();
check('where there is no file, no check has written one, & that is said', readCoverageRecord() === array(FALSE, array(), $noneWritten));
$good = array('Record' => 1, 'CheckedAt' => $then, 'Whole' => TRUE, 'Parts' => array(array('Part' => 'ScanCore', 'State' => 'ready'), array('Part' => 'ClamAV', 'State' => 'off')));
$notRecords = array(
  'nothing at all' => '',
  'text that is not JSON' => 'ScanCore is ready',
  'a number' => '7',
  'a list of nothing' => '[]',
  'a fifth thing' => json_encode(array_merge($good, array('Host' => 'here'))),
  'no Record' => json_encode(array('CheckedAt' => $then, 'Whole' => TRUE, 'Parts' => array(), 'Other' => 1)),
  'no CheckedAt' => json_encode(array('Record' => 1, 'Whole' => TRUE, 'Parts' => array(), 'Other' => 1)),
  'no Whole' => json_encode(array('Record' => 1, 'CheckedAt' => $then, 'Parts' => array(), 'Other' => 1)),
  'no Parts' => json_encode(array('Record' => 1, 'CheckedAt' => $then, 'Whole' => TRUE, 'Other' => 1)),
  'three things' => json_encode(array('Record' => 1, 'CheckedAt' => $then, 'Whole' => TRUE)),
  'a Record of 2' => json_encode(array_merge($good, array('Record' => 2))),
  'a Record that is text' => json_encode(array_merge($good, array('Record' => '1'))),
  'a Record that is TRUE' => json_encode(array_merge($good, array('Record' => TRUE))),
  'a Record of 1.0' => '{"Record":1.0,"CheckedAt":'.$then.',"Whole":true,"Parts":[]}',
  'a time of 0' => json_encode(array_merge($good, array('CheckedAt' => 0))),
  'a time before 1970' => json_encode(array_merge($good, array('CheckedAt' => -5))),
  'a time that is text' => json_encode(array_merge($good, array('CheckedAt' => (string)$then))),
  'a time that is not whole' => '{"Record":1,"CheckedAt":'.$then.'.5,"Whole":true,"Parts":[]}',
  'a Whole of 1' => json_encode(array_merge($good, array('Whole' => 1))),
  'a Whole that is text' => json_encode(array_merge($good, array('Whole' => 'true'))),
  'a Whole of nothing' => json_encode(array_merge($good, array('Whole' => NULL))),
  'Parts that are text' => json_encode(array_merge($good, array('Parts' => 'ScanCore'))),
  'Parts keyed by name' => json_encode(array_merge($good, array('Parts' => array('ScanCore' => array('Part' => 'ScanCore', 'State' => 'ready'))))),
  'Parts numbered from 1' => '{"Record":1,"CheckedAt":'.$then.',"Whole":true,"Parts":{"1":{"Part":"ScanCore","State":"ready"}}}',
  'Parts with a number left out' => '{"Record":1,"CheckedAt":'.$then.',"Whole":true,"Parts":{"0":{"Part":"ScanCore","State":"ready"},"2":{"Part":"ClamAV","State":"off"}}}',
  'a part that is text' => json_encode(array_merge($good, array('Parts' => array('ScanCore')))),
  'a part with a third thing' => json_encode(array_merge($good, array('Parts' => array(array('Part' => 'ScanCore', 'State' => 'ready', 'Note' => 'x'))))),
  'a part with no State' => json_encode(array_merge($good, array('Parts' => array(array('Part' => 'ScanCore', 'Kind' => 'scanner'))))),
  'a part with no Part' => json_encode(array_merge($good, array('Parts' => array(array('Name' => 'ScanCore', 'State' => 'ready'))))),
  'a part with a State of nothing' => json_encode(array_merge($good, array('Parts' => array(array('Part' => 'ScanCore', 'State' => NULL))))),
  'a state that is none of the five' => json_encode(array_merge($good, array('Parts' => array(array('Part' => 'ScanCore', 'State' => 'unlisted'))))),
  'a name that is empty' => json_encode(array_merge($good, array('Parts' => array(array('Part' => '', 'State' => 'ready'))))),
  'a name that is a number' => json_encode(array_merge($good, array('Parts' => array(array('Part' => 7, 'State' => 'ready'))))),
  'a name with a line break in it' => json_encode(array_merge($good, array('Parts' => array(array('Part' => "Scan\nCore", 'State' => 'ready'))))),
  'a name of 1001 bytes' => json_encode(array_merge($good, array('Parts' => array(array('Part' => str_repeat('a', 1001), 'State' => 'ready'))))),
  'one part twice' => json_encode(array_merge($good, array('Parts' => array(array('Part' => 'ScanCore', 'State' => 'ready'), array('Part' => 'ScanCore', 'State' => 'off'))))),
  'a good part & then a bad one' => json_encode(array_merge($good, array('Parts' => array(array('Part' => 'ScanCore', 'State' => 'ready'), array('Part' => 'ClamAV', 'State' => 'gone'))))),
  'a bad part & then a good one' => json_encode(array_merge($good, array('Parts' => array(array('Part' => 'ClamAV', 'State' => 'gone'), array('Part' => 'ScanCore', 'State' => 'ready'))))),
  'a record cut where it is read' => json_encode(array('Record' => 1, 'CheckedAt' => $then, 'Whole' => TRUE, 'Parts' => partsOf(rowsOfLength(70000)))));
foreach ($notRecords as $what => $text) { writeRecord($text); check('a file that holds '.$what.' is not believed, & that is said', readCoverageRecord() === array(FALSE, array(), $unbelieved), json_encode(readCoverageRecord())); }
// A record is read to 65536 bytes & no further. JSON may hold spaces between its values, so a record can be made any length to the byte.
// One that is whole at 65537 bytes is cut where it is read, & what is left of it is no record. A survivor of Documentation/Build/Tests/hrprotect-mutate.py showed that no check asked.
function paddedRecord($wanted) { global $then; $record = json_encode(array('Record' => 1, 'CheckedAt' => $then, 'Whole' => TRUE, 'Parts' => array(array('Part' => 'ScanCore', 'State' => 'ready')))); return substr($record, 0, -1).str_repeat(' ', $wanted - strlen($record)).'}'; }
writeRecord(paddedRecord(65536));
check('a record of 65536 bytes with no line break is read whole & believed', strlen(paddedRecord(65536)) === 65536 && readCoverageRecord() === array(TRUE, array('CheckedAt' => $then, 'Whole' => TRUE, 'Parts' => array('ScanCore' => 'ready')), ''), json_encode(readCoverageRecord()));
writeRecord(paddedRecord(65537));
check('one of 65537 bytes is cut where it is read & is not believed, though the whole of it is a record', strlen(paddedRecord(65537)) === 65537 && json_decode(paddedRecord(65537), TRUE) === json_decode(paddedRecord(65536), TRUE) && readCoverageRecord() === array(FALSE, array(), $unbelieved), json_encode(readCoverageRecord()));
writeRecord(json_encode($good));
check('the record those were made from is believed, with or without a line break at its end', readCoverageRecord() === array(TRUE, array('CheckedAt' => $then, 'Whole' => TRUE, 'Parts' => array('ScanCore' => 'ready', 'ClamAV' => 'off')), ''));
writeRecord('{"Record":1,"CheckedAt":'.$then.',"Whole":true,"Parts":{"0":{"Part":"ScanCore","State":"ready"},"1":{"Part":"ClamAV","State":"off"}}}');
check('parts numbered from 0 with none left out are a list, however JSON wrote them', readCoverageRecord()[0] === TRUE);
// What cannot be read at all is told from what is not there.
noRecord(); makeFolder($CoverageStateFile, 0700);
check('a folder where the record goes is not read, & the kernel\'s reason is handed on', readCoverageRecord() === array(FALSE, array(), 'What the last check wrote down could not be read. '.$CoverageStateFile.' is not a plain file & was not read.'), json_encode(readCoverageRecord()));
noRecord(); $elsewhere = writeScratchFile($base.'/a-record-elsewhere.txt', json_encode($good), 0600); symlink($elsewhere, $CoverageStateFile);
check('a link to a record is not followed', readCoverageRecord() === array(FALSE, array(), 'What the last check wrote down could not be read. '.$CoverageStateFile.' is not a plain file & was not read.'));
noRecord(); link($elsewhere, $CoverageStateFile); clearstatcache(TRUE);
check('a record with a second name is not read', readCoverageRecord() === array(FALSE, array(), 'What the last check wrote down could not be read. '.$CoverageStateFile.' has more than one name & was not read.'), json_encode(readCoverageRecord()));
noRecord(); $savedFile = $CoverageStateFile; $CoverageStateFile = $base.'/no-such-folder/coverage.state';
check('a scan folder that is not there holds no record, as before the first scan', readCoverageRecord() === array(FALSE, array(), $noneWritten));
$CoverageStateFile = $savedFile;
check('reading logs nothing & keeps no event', $TestLog === array() && $EventFacts === array());


// 4. Where the check stands, as a part of HRProtect. Until the Engine's applicationTimerState() is defined here, it is an Engine without one.
noRecord(); quietly();
$noSystemd = 'systemd is not running on this server, so nothing HRProtect writes looks at these parts on a schedule.  sudo php protectCore.php --app-coverage-scheduled  looks once.';
check('an Engine that cannot say where a timer stands leaves the check off', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'off', '', $noSystemd), json_encode(checkCoverageRow()));
// What the Engine says of a timer, which is whether systemd could be asked & what is known. It keeps the name it was asked about.
$Timer = array(FALSE, array('Installed' => FALSE, 'Enabled' => FALSE, 'Active' => FALSE, 'Next' => '')); $TimerCalls = array();
if (!function_exists('applicationTimerState')) { function applicationTimerState($timerKey) { global $Timer, $TimerCalls; $TimerCalls[] = $timerKey; return $Timer; } }
function timer($asked, $installed, $enabled, $active, $next = '') { global $Timer; $Timer = array($asked, array('Installed' => $installed, 'Enabled' => $enabled, 'Active' => $active, 'Next' => $next)); }
$notEnabled = 'Its timer is written & not enabled, so a part that stops watching is found when somebody asks.  sudo systemctl enable --now hrprotect-coverage.timer  enables it.';
$notRunning = 'Its timer is enabled & is not running.  sudo systemctl start hrprotect-coverage.timer  starts it.';
$looking = 'It looks at every part without being asked.';
quietly(); timer(FALSE, TRUE, TRUE, TRUE, 'Thu 2026-12-03 21:00:00 UTC');
check('where systemd is not running the check is off, whatever is written, & the row names the command that looks once', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'off', '', $noSystemd) && $TimerCalls === array('coverage'), json_encode(checkCoverageRow()));
timer(TRUE, FALSE, FALSE, FALSE);
check('a timer that is not installed is off, & the row says what writes it', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'off', '', $offNote), json_encode(checkCoverageRow()));
timer(TRUE, TRUE, FALSE, FALSE);
check('one that is written & not enabled is off, & the row says what enables it', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'off', '', $notEnabled), json_encode(checkCoverageRow()));
timer(TRUE, TRUE, FALSE, TRUE);
check('one that is running & not enabled is still off, because it is gone at the next start of the server', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'off', '', $notEnabled));
timer(TRUE, TRUE, TRUE, FALSE);
check('one that is enabled & not running is unable, & the row says what starts it', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'unable', '', $notRunning), json_encode(checkCoverageRow()));
timer(TRUE, FALSE, TRUE, FALSE);
check('so is one systemd calls enabled where no unit is written', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'unable', '', $notRunning));
timer(TRUE, TRUE, TRUE, TRUE);
// A timer that runs is not a check that looked. No check has written anything down here yet, & this suite is root, so the row says so.
check('one that is enabled & running is ready, & root is told that no check has written down what it saw', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'ready', '', $looking.' '.$noneWritten), json_encode(checkCoverageRow()));
timer(TRUE, TRUE, TRUE, TRUE, 'Thu 2026-12-03 21:00:00 UTC');
check('& the row says when systemd runs it next, where systemd names a time', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'ready', '', $looking.' systemd runs it next on Thu 2026-12-03 21:00:00 UTC. '.$noneWritten), json_encode(checkCoverageRow()));
foreach (array(FALSE, NULL, 1, 'TRUE') as $notRoot) { $RunningAsRoot = $notRoot; check('an account that is not root is told where the timer stands & no more, & '.json_encode($notRoot).' is not root', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'ready', '', $looking.' systemd runs it next on Thu 2026-12-03 21:00:00 UTC.'), json_encode(checkCoverageRow())); }
$RunningAsRoot = TRUE;
foreach (array(1, 'yes', 'TRUE', NULL) as $notTrue) {
  timer(TRUE, TRUE, $notTrue, TRUE); $notEnabledRow = checkCoverageRow();
  timer(TRUE, TRUE, TRUE, $notTrue); $notActiveRow = checkCoverageRow();
  timer(TRUE, $notTrue, FALSE, FALSE); $notInstalledRow = checkCoverageRow();
  check('a timer is enabled, running & installed only where the Engine says TRUE, & '.json_encode($notTrue).' is not that', $notEnabledRow['State'] === 'off' && $notEnabledRow['Note'] === $notEnabled && $notActiveRow['State'] === 'unable' && $notInstalledRow['Note'] === $offNote, json_encode(array($notEnabledRow, $notActiveRow, $notInstalledRow))); }
// When a check last looked is read from what it wrote down, & is said whichever way the timer stands.
recordOf(partsOf(rows()), $then, TRUE);
timer(TRUE, TRUE, TRUE, TRUE, 'Thu 2026-12-03 21:00:00 UTC');
check('the row says when a check last looked & that it found coverage whole, & nothing of why no record was read', checkCoverageRow()['Note'] === $looking.' systemd runs it next on Thu 2026-12-03 21:00:00 UTC. It last looked '.$thenText.' & found coverage whole.', checkCoverageRow()['Note']);
timer(TRUE, FALSE, FALSE, FALSE);
check('it says so where the check is off', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'off', '', $offNote.' It last looked '.$thenText.' & found coverage whole.'));
timer(FALSE, FALSE, FALSE, FALSE);
check('& where systemd is not running, as where somebody ran the check by hand', checkCoverageRow()['Note'] === $noSystemd.' It last looked '.$thenText.' & found coverage whole.');
recordOf(partsOf(rows()), $then + 86400, FALSE); timer(TRUE, TRUE, TRUE, FALSE);
check('a check that found coverage not whole is said to have', checkCoverageRow() === row('Scheduled check', 'timer', 4, 'unable', '', $notRunning.' It last looked December 4, 2026, 7:00 pm & found coverage not whole.'), json_encode(checkCoverageRow()));
writeRecord('not a record'); timer(TRUE, TRUE, TRUE, TRUE);
check('a record that is not believed is not quoted, & a row that is ready says that it was not believed', checkCoverageRow()['Note'] === $looking.' '.$unbelieved, checkCoverageRow()['Note']);
timer(TRUE, FALSE, FALSE, FALSE);
check('a row that is not ready says nothing of it, because nothing there claims that anything looks', checkCoverageRow()['Note'] === $offNote, checkCoverageRow()['Note']);
timer(TRUE, TRUE, TRUE, TRUE);
noRecord();
check('one that is not there is said to be that', checkCoverageRow()['Note'] === $looking.' '.$noneWritten, checkCoverageRow()['Note']);
makeFolder($CoverageStateFile, 0700);
check('& one that could not be read is said to be that, with the kernel\'s reason', checkCoverageRow()['Note'] === $looking.' What the last check wrote down could not be read. '.$CoverageStateFile.' is not a plain file & was not read.', checkCoverageRow()['Note']);
noRecord();
// What the row holds is fit to print, whatever systemd said.
timer(TRUE, TRUE, TRUE, TRUE, "Thu\x1b[2J 21:00");
check('a time holding what a terminal would obey is made printable', checkCoverageRow()['Note'] === $looking.' systemd runs it next on Thu?[2J 21:00. '.$noneWritten, checkCoverageRow()['Note']);
timer(TRUE, TRUE, TRUE, TRUE, str_repeat('9', 2000));
check('a note longer than 1000 bytes is cut there', strlen(checkCoverageRow()['Note']) === 1003 && substr(checkCoverageRow()['Note'], -3) === '...' && strpos(checkCoverageRow()['Note'], $looking.' systemd runs it next on 999') === 0);
timer(TRUE, TRUE, TRUE, TRUE, 0);
check('a time that is the number 0 is still a time the Engine named, & is shown', checkCoverageRow()['Note'] === $looking.' systemd runs it next on 0. '.$noneWritten);
// What the check works for is read from $PartCategories.
timer(TRUE, TRUE, TRUE, TRUE);
$placed = $PartCategories;
$PartCategories = array('Scheduled check' => '2'); check('the row is placed under what $PartCategories says the check works for, as a whole number', checkCoverageRow()['Category'] === 2);
$PartCategories = array('Scheduled scan' => 1); check('a check that is not placed is of no category', checkCoverageRow()['Category'] === 0);
$PartCategories = 'none'; check('& so is one where nothing is placed at all', checkCoverageRow()['Category'] === 0);
$PartCategories = $placed;
quietly(); checkCoverageRow();
check('the Engine is asked once, about the timer named coverage, & nothing is logged or kept for looking', $TimerCalls === array('coverage') && $TestLog === array() && $EventFacts === array(), json_encode($TimerCalls));


// 5. What changed between two checks. It decides & does nothing else.
function lost($part, $to, $category, $note, $from = 'ready') { return array('Part' => $part, 'Change' => 'lost', 'From' => $from, 'To' => $to, 'Category' => $category, 'Note' => $note); }
function gained($part, $from, $category, $note) { return array('Part' => $part, 'Change' => 'gained', 'From' => $from, 'To' => 'ready', 'Category' => $category, 'Note' => $note); }
quietly();
check('nothing changed where every part stands as it did', coverageChanges(statesOf(rows()), rows()) === array());
foreach (array('off', 'detached', 'refused', 'unable') as $state) {
  check('a part that was ready & is '.$state.' stopped watching', coverageChanges(statesOf(rows()), rows(array('ScanCore' => array('State' => $state, 'Note' => 'why')))) === array(lost('ScanCore', $state, 1, 'why')), json_encode(coverageChanges(statesOf(rows()), rows(array('ScanCore' => array('State' => $state, 'Note' => 'why'))))));
  check('one that was '.$state.' & is ready is watching', coverageChanges(statesOf(rows(array('Event Core' => array('State' => $state)))), rows()) === array(gained('Event Core', $state, 4, 'What is done & found is recorded.')), json_encode(coverageChanges(statesOf(rows(array('Event Core' => array('State' => $state)))), rows())));
  foreach (array('off', 'detached', 'refused', 'unable') as $other) if ($other !== $state) check('one that was '.$state.' & is '.$other.' has neither stopped nor begun', coverageChanges(statesOf(rows(array('ClamAV' => array('State' => $state)))), rows(array('ClamAV' => array('State' => $other)))) === array()); }
foreach ($states as $state) check('a part the last check did not list is new, & nothing is said of one that is '.$state, coverageChanges(statesOf(rows(array('Quarantine' => NULL))), rows(array('Quarantine' => array('State' => $state)))) === array());
check('a part that was ready & is no longer listed stopped watching, & is placed by $PartCategories', coverageChanges(statesOf(rows()), rows(array('ScanCore' => NULL, 'Event Core' => NULL))) === array(lost('ScanCore', 'unlisted', 1, ''), lost('Event Core', 'unlisted', 4, '')), json_encode(coverageChanges(statesOf(rows()), rows(array('ScanCore' => NULL, 'Event Core' => NULL)))));
foreach (array('off', 'detached', 'refused', 'unable') as $state) check('one that was '.$state.' & is no longer listed did not', coverageChanges(statesOf(rows(array('ClamAV' => array('State' => $state)))), rows(array('ClamAV' => NULL))) === array());
check('each change is in the order of the rows, & the parts that are no longer listed come last', coverageChanges(array('Gone' => 'ready', 'Event Core' => 'off', 'ScanCore' => 'ready', 'Quarantine' => 'ready', 'Also gone' => 'ready'), rows(array('ScanCore' => array('State' => 'refused', 'Note' => 'r'), 'Quarantine' => array('State' => 'off', 'Note' => 'o')))) === array(lost('ScanCore', 'refused', 1, 'r'), lost('Quarantine', 'off', 1, 'o'), gained('Event Core', 'off', 4, 'What is done & found is recorded.'), lost('Gone', 'unlisted', 4, ''), lost('Also gone', 'unlisted', 4, '')), json_encode(coverageChanges(array('Gone' => 'ready', 'Event Core' => 'off', 'ScanCore' => 'ready', 'Quarantine' => 'ready', 'Also gone' => 'ready'), rows(array('ScanCore' => array('State' => 'refused', 'Note' => 'r'), 'Quarantine' => array('State' => 'off', 'Note' => 'o'))))));
// What a change is placed under.
foreach (array(1, 2, 3, 4) as $category) check('a change is of category '.$category.' where its row is', coverageChanges(array('Alpha' => 'ready'), array(row('Alpha', 'scanner', $category, 'unable', '', '')))[0]['Category'] === $category);
foreach (array(0, 5, -1, '1', NULL, 1.0, TRUE) as $category) check('& of 4, the blue team, where its row is of '.json_encode($category).', because an event has no such category', coverageChanges(array('Alpha' => 'ready'), array(row('Alpha', 'scanner', $category, 'unable', '', '')))[0]['Category'] === 4);
$noCategory = row('Alpha', 'scanner', 1, 'unable', '', ''); unset($noCategory['Category']);
check('& where its row has none', coverageChanges(array('Alpha' => 'ready'), array($noCategory))[0]['Category'] === 4);
$PartCategories = array('Alpha' => 2, 'Beta' => 0, 'Gamma' => 5, 'Delta' => '3');
check('a part that is no longer listed is of the category it was placed under, & of 4 where that is no category or it was not placed', array_column(coverageChanges(array('Alpha' => 'ready', 'Beta' => 'ready', 'Gamma' => 'ready', 'Delta' => 'ready', 'Epsilon' => 'ready'), array()), 'Category') === array(2, 4, 4, 4, 4), json_encode(coverageChanges(array('Alpha' => 'ready', 'Beta' => 'ready', 'Gamma' => 'ready', 'Delta' => 'ready', 'Epsilon' => 'ready'), array())));
$PartCategories = 'none';
check('& of 4 where nothing is placed at all', coverageChanges(array('Alpha' => 'ready'), array())[0]['Category'] === 4);
$PartCategories = $placed;
$noNote = row('Alpha', 'scanner', 1, 'unable', '', ''); unset($noNote['Note']);
check('a row with no note, or a note that is not text, is a change with an empty one', coverageChanges(array('Alpha' => 'ready'), array($noNote))[0]['Note'] === '' && coverageChanges(array('Alpha' => 'ready'), array(row('Alpha', 'scanner', 1, 'unable', '', array('why'))))[0]['Note'] === '');
// What is passed over.
check('a row that is not whole, or not fit to be written down, is passed over, & so is the second of two with one name', coverageChanges(array('Alpha' => 'ready', 'Beta' => 'ready'), array('Alpha', NULL, array('Part' => 'Alpha'), array('State' => 'unable'), row('Alpha', 'scanner', 1, 'gone', '', ''), row('Alpha', 'scanner', 1, 'unable', '', 'first'), row('Alpha', 'scanner', 1, 'off', '', 'second'), row('Beta', 'scanner', 1, 'ready', '', ''))) === array(lost('Alpha', 'unable', 1, 'first')), json_encode(coverageChanges(array('Alpha' => 'ready', 'Beta' => 'ready'), array('Alpha', NULL, array('Part' => 'Alpha'), array('State' => 'unable'), row('Alpha', 'scanner', 1, 'gone', '', ''), row('Alpha', 'scanner', 1, 'unable', '', 'first'), row('Alpha', 'scanner', 1, 'off', '', 'second'), row('Beta', 'scanner', 1, 'ready', '', '')))));
check('a part whose earlier state is not text is passed over', coverageChanges(array('Alpha' => array('ready'), 'Beta' => TRUE, 'Gamma' => 1), array(row('Alpha', 'scanner', 1, 'unable', '', ''), row('Beta', 'scanner', 1, 'unable', '', ''))) === array());
foreach (array(NULL, 'ScanCore', 7, FALSE) as $noParts) check('earlier parts that are '.json_encode($noParts).' are no parts, so nothing changed', coverageChanges($noParts, rows(array('ScanCore' => array('State' => 'unable')))) === array());
foreach (array(NULL, 'rows', 7) as $noRows) check('rows that are '.json_encode($noRows).' are no rows, so every part that was ready is no longer listed', coverageChanges(array('Alpha' => 'ready', 'Beta' => 'off'), $noRows) === array(lost('Alpha', 'unlisted', 4, '')));
check('a part whose name is a number is found by it', coverageChanges(array('0' => 'ready', '123' => 'off', '7' => 'ready'), array(row('0', 'scanner', 1, 'off', '', 'n'), row('123', 'scanner', 1, 'ready', '', 'm'))) === array(lost('0', 'off', 1, 'n'), gained('123', 'off', 1, 'm'), lost('7', 'unlisted', 4, '')), json_encode(coverageChanges(array('0' => 'ready', '123' => 'off', '7' => 'ready'), array(row('0', 'scanner', 1, 'off', '', 'n'), row('123', 'scanner', 1, 'ready', '', 'm')))));
check('deciding logs nothing & keeps no event', $TestLog === array() && $EventFacts === array());


// 6. Saying that a part stopped watching, or is watching, & keeping the event of it.
function eventOf($kind, $category, $severity, $summary, $part, $from, $to, $note, $since) { return array('Source' => 'coverage', 'Kind' => $kind, 'Category' => $category, 'Severity' => $severity, 'Summary' => $summary, 'Subject' => array('Part' => $part), 'Detail' => array('From' => $from, 'To' => $to, 'Note' => $note, 'LastCheckedAt' => $since)); }
foreach (array('detached' => 'high', 'refused' => 'high', 'unable' => 'high', 'off' => 'medium') as $state => $severity) {
  quietly();
  $said = noteCoverageChange(lost('ClamAV', $state, 1, 'Why it stands there.'), $then);
  $sentence = 'ClamAV stopped watching. It was ready at the last check, on '.$thenText.', & is '.$state.'. Why it stands there.';
  check('a part that is now '.$state.' is said to have stopped watching, with what its row says', $said === $sentence, $said);
  check('it is a warning, which names the check of coverage', $TestLog === array('WARNING!!! A part stopped watching. ClamAV was ready at the last check of coverage, on '.$thenText.', & is '.$state.'. Why it stands there.'), json_encode($TestLog));
  check('& an event, coverage.lost, of '.$severity.' severity & of the category the part works for', $EventFacts === array(eventOf('coverage.lost', 1, $severity, $sentence, 'ClamAV', 'ready', $state, 'Why it stands there.', $then)), json_encode($EventFacts)); }
quietly();
$said = noteCoverageChange(lost('ScanCore', 'unlisted', 4, ''), $then);
check('a part that is no longer listed is said to be no longer a part of this installation, & nothing follows', $said === 'ScanCore stopped watching. It was ready at the last check, on '.$thenText.', & is no longer a part of this installation.' && $TestLog === array('WARNING!!! A part stopped watching. ScanCore was ready at the last check of coverage, on '.$thenText.', & is no longer a part of this installation.'), json_encode(array($said, $TestLog)));
check('its event is of medium severity, & holds the state as unlisted', $EventFacts === array(eventOf('coverage.lost', 4, 'medium', $said, 'ScanCore', 'ready', 'unlisted', '', $then)), json_encode($EventFacts));
foreach (array('off', 'detached', 'refused', 'unable') as $state) {
  quietly();
  $said = noteCoverageChange(gained('Event Core', $state, 4, 'What is done & found is recorded.'), $then);
  $sentence = 'Event Core is watching. It was '.$state.' at the last check, on '.$thenText.', & is ready.';
  check('a part that was '.$state.' is said to be watching, & what its row says is left out', $said === $sentence && $TestLog === array('WARNING!!! A part is watching that was not. Event Core was '.$state.' at the last check of coverage, on '.$thenText.', & is ready.'), json_encode(array($said, $TestLog)));
  check('its event is coverage.gained, of severity info, & holds what the row says', $EventFacts === array(eventOf('coverage.gained', 4, 'info', $sentence, 'Event Core', $state, 'ready', 'What is done & found is recorded.', $then)), json_encode($EventFacts)); }
foreach (array(1, 2, 3, 4) as $category) { quietly(); noteCoverageChange(lost('Alpha', 'unable', $category, ''), $then); noteCoverageChange(gained('Alpha', 'off', $category, ''), $then); check('an event is of category '.$category.' where its change is', array_column($EventFacts, 'Category') === array($category, $category)); }
foreach (array(0, 5, '1', NULL, 1.0) as $category) { quietly(); noteCoverageChange(lost('Alpha', 'unable', $category, ''), $then); noteCoverageChange(gained('Alpha', 'off', $category, ''), $then); check('& of 4 where its change is of '.json_encode($category), array_column($EventFacts, 'Category') === array(4, 4)); }
quietly(); $EventAnswer = FALSE;
$said = noteCoverageChange(lost('ClamAV', 'unable', 1, 'Why.'), $then);
check('an event that could not be kept changes neither what is said nor what is logged', $said === 'ClamAV stopped watching. It was ready at the last check, on '.$thenText.', & is unable. Why.' && count($TestLog) === 1 && count($EventFacts) === 1);
$EventAnswer = TRUE;
// Whatever a change holds is made fit to print.
quietly();
$said = noteCoverageChange(array('Part' => "Cl\x1b[2Jam", 'Change' => 'lost', 'From' => "rea\ndy", 'To' => "un\table", 'Category' => 1, 'Note' => "It\x07 rang."), $then);
check('a name, a state & a note that hold what a terminal would obey are each made printable', $said === 'Cl?[2Jam stopped watching. It was rea?dy at the last check, on '.$thenText.', & is un?able. It? rang.' && $TestLog === array('WARNING!!! A part stopped watching. Cl?[2Jam was rea?dy at the last check of coverage, on '.$thenText.', & is un?able. It? rang.') && $EventFacts[0]['Subject'] === array('Part' => 'Cl?[2Jam') && $EventFacts[0]['Detail']['Note'] === 'It? rang.', json_encode(array($said, $TestLog)));
check('a state that is not one of the three nobody chose is of medium severity', $EventFacts[0]['Severity'] === 'medium');
quietly();
$said = noteCoverageChange(lost(str_repeat('n', 1500), 'unable', 1, str_repeat('w', 1500)), $then);
check('a name & a note longer than 1000 bytes are each cut there', $EventFacts[0]['Subject']['Part'] === str_repeat('n', 1000).'...' && $EventFacts[0]['Detail']['Note'] === str_repeat('w', 1000).'...' && strpos($said, str_repeat('n', 1000).'... stopped watching.') === 0 && substr($said, -1004) === ' '.str_repeat('w', 1000).'...');
quietly();
$said = noteCoverageChange(lost('ClamAV', str_repeat('t', 1500), 1, '', str_repeat('f', 1500)), $then);
check('the state a part was in & the state it is in are each cut there as well', $said === 'ClamAV stopped watching. It was '.str_repeat('f', 1000).'... at the last check, on '.$thenText.', & is '.str_repeat('t', 1000).'....' && $EventFacts[0]['Detail']['From'] === str_repeat('f', 1000).'...' && $EventFacts[0]['Detail']['To'] === str_repeat('t', 1000).'...' && $TestLog === array('WARNING!!! A part stopped watching. ClamAV was '.str_repeat('f', 1000).'... at the last check of coverage, on '.$thenText.', & is '.str_repeat('t', 1000).'....'), json_encode(array(strlen($said), array_map('strlen', $TestLog))));
quietly();
$said = noteCoverageChange(gained('ClamAV', str_repeat('f', 1500), 1, ''), $then);
check('& so is the state a part that is watching was in', $said === 'ClamAV is watching. It was '.str_repeat('f', 1000).'... at the last check, on '.$thenText.', & is ready.' && $EventFacts[0]['Detail']['From'] === str_repeat('f', 1000).'...', json_encode(strlen($said)));
quietly();
$said = noteCoverageChange(array('Part' => array('ClamAV'), 'Change' => 'lost', 'From' => NULL, 'To' => array(), 'Category' => 1, 'Note' => array('why')), $then);
check('what is not text is shown as nothing, & PHP raises nothing over it', $said === ' stopped watching. It was  at the last check, on '.$thenText.', & is .' && count($TestLog) === 1 && $EventFacts[0]['Subject'] === array('Part' => ''), $said);
foreach (array(NULL, 'ClamAV', 7, array()) as $noChange) {
  quietly(); $said = noteCoverageChange($noChange, $then);
  check('a change that is '.json_encode($noChange).' is said as a part with no name that stopped watching, so nothing handed here goes unsaid', $said === ' stopped watching. It was  at the last check, on '.$thenText.', & is .' && $EventFacts[0]['Kind'] === 'coverage.lost' && $EventFacts[0]['Severity'] === 'medium' && $EventFacts[0]['Category'] === 4, $said); }
quietly(); noteCoverageChange(array('Part' => 'Alpha', 'Change' => 'Gained', 'From' => 'off', 'To' => 'ready', 'Category' => 1, 'Note' => ''), $then);
check('a change is gained only where it says exactly that', $EventFacts[0]['Kind'] === 'coverage.lost');
quietly(); noteCoverageChange(lost('Alpha', 'unable', 1, ''), '1796324400'); noteCoverageChange(lost('Alpha', 'unable', 1, ''), 0);
check('when the last check looked is kept as a whole number, whatever it was handed as', $EventFacts[0]['Detail']['LastCheckedAt'] === 1796324400 && $EventFacts[1]['Detail']['LastCheckedAt'] === 0 && strpos($TestLog[1], ', on January 1, 1970, 12:00 am, ') !== FALSE);
// The two lines ABOUT_COVERAGE.txt shows are what is said, to the letter.
$document = (string)file_get_contents($tree.'/Documentation/ABOUT_COVERAGE.txt');
quietly();
$shownLost = noteCoverageChange(lost('Scheduled scan', 'unable', 1, 'Its timer is enabled & is not running.  sudo systemctl start hrprotect-scan.timer  starts it.'), $then);
$shownGained = noteCoverageChange(gained('Event Core', 'off', 4, 'What is done & found is recorded.'), $then);
check('ABOUT_COVERAGE.txt shows a part that stopped watching & one that is watching as each is said', strpos($document, PHP_EOL.'    '.$shownLost.PHP_EOL.'    '.$shownGained.PHP_EOL) !== FALSE, $shownLost.' | '.$shownGained);


// 7. A check with no earlier one to compare with.
quietly();
$said = noteCoverageBaseline(rows(), TRUE, $noneWritten);
check('the first check says that it has no earlier one to compare with, & why it read none', $said === 'This check has no earlier one to compare with, so it says nothing of what changed. '.$noneWritten, $said);
check('it is a warning', $TestLog === array('WARNING!!! A check of coverage on a schedule had no earlier one to compare with, so it said nothing of what changed. '.$noneWritten), json_encode($TestLog));
check('& an event, coverage.baseline, of category 4 & severity info, which holds every part with its state', $EventFacts === array(array('Source' => 'coverage', 'Kind' => 'coverage.baseline', 'Category' => 4, 'Severity' => 'info', 'Summary' => 'A check of coverage had no earlier one to compare with. It listed 6 part(s) & found coverage whole.', 'Detail' => array('Whole' => TRUE, 'Parts' => partsOf(rows()), 'Notice' => $noneWritten))), json_encode($EventFacts));
quietly();
$notWhole = rows(array('ClamAV' => array('State' => 'unable'), 'Event Core' => array('State' => 'refused')));
noteCoverageBaseline($notWhole, FALSE, $unbelieved);
check('where coverage is not whole the event is of medium severity, & names each part that is not watching', $EventFacts[0]['Severity'] === 'medium' && $EventFacts[0]['Summary'] === 'A check of coverage had no earlier one to compare with. It listed 6 part(s) & found coverage not whole. ClamAV is unable, Event Core is refused.' && $EventFacts[0]['Detail'] === array('Whole' => FALSE, 'Parts' => partsOf($notWhole), 'Notice' => $unbelieved), json_encode($EventFacts));
quietly(); noteCoverageBaseline(rows(), FALSE, '');
check('coverage that is not whole with no part to name, as where no scanner is ready, ends where it says so', $EventFacts[0]['Summary'] === 'A check of coverage had no earlier one to compare with. It listed 6 part(s) & found coverage not whole.');
foreach (array(1, 'TRUE', NULL) as $notTrue) { quietly(); noteCoverageBaseline(rows(), $notTrue, ''); check('coverage that is '.json_encode($notTrue).' is not whole', $EventFacts[0]['Severity'] === 'medium' && $EventFacts[0]['Detail']['Whole'] === FALSE); }
quietly();
$said = noteCoverageBaseline(rows(), TRUE, '');
check('with no reason to give, the sentence & the warning end without a space', $said === 'This check has no earlier one to compare with, so it says nothing of what changed.' && $TestLog === array('WARNING!!! A check of coverage on a schedule had no earlier one to compare with, so it said nothing of what changed.') && $EventFacts[0]['Detail']['Notice'] === '');
quietly();
$said = noteCoverageBaseline(array(row('Alpha', 'scanner', 1, 'ready', '', ''), 'Beta', array('Part' => 'Gamma'), row("De\nlta", 'scanner', 1, 'ready', '', ''), row('Epsilon', 'scanner', 1, 'gone', '', '')), TRUE, "It\x1b[2J was gone.");
check('a row that is not fit to be written down is neither counted nor kept, & the reason is made printable', $EventFacts[0]['Summary'] === 'A check of coverage had no earlier one to compare with. It listed 1 part(s) & found coverage whole.' && $EventFacts[0]['Detail']['Parts'] === array(array('Part' => 'Alpha', 'State' => 'ready')) && $EventFacts[0]['Detail']['Notice'] === 'It?[2J was gone.' && $said === 'This check has no earlier one to compare with, so it says nothing of what changed. It?[2J was gone.', json_encode($EventFacts));
quietly();
$said = noteCoverageBaseline(rows(), TRUE, str_repeat('r', 1500));
check('a reason longer than 1000 bytes is cut where it is said, where it is logged & where it is kept', $said === 'This check has no earlier one to compare with, so it says nothing of what changed. '.str_repeat('r', 1000).'...' && $TestLog === array('WARNING!!! A check of coverage on a schedule had no earlier one to compare with, so it said nothing of what changed. '.str_repeat('r', 1000).'...') && $EventFacts[0]['Detail']['Notice'] === str_repeat('r', 1000).'...', json_encode(array(strlen($said), array_map('strlen', $TestLog))));
foreach (array(NULL, 'rows') as $noRows) { quietly(); noteCoverageBaseline($noRows, TRUE, ''); check('rows that are '.json_encode($noRows).' are no part', $EventFacts[0]['Detail']['Parts'] === array() && strpos($EventFacts[0]['Summary'], 'It listed 0 part(s)') !== FALSE); }
quietly(); $EventAnswer = FALSE;
check('an event that could not be kept changes neither what is said nor what is logged', noteCoverageBaseline(rows(), TRUE, $noneWritten) === 'This check has no earlier one to compare with, so it says nothing of what changed. '.$noneWritten && count($TestLog) === 1);
$EventAnswer = TRUE;


// 8. --app-coverage-scheduled.
function gathered($rows, $whole = TRUE, $notes = array(), $listed = TRUE) { global $Gathered; $Gathered = array($listed, $whole, $rows, $notes, FALSE); }
function scheduled($typed = '', $probe = FALSE) { return printing('runScheduledCoverageCommand', $typed, $probe); }
// What is printed of the parts HRProtect is shipped with, where the last row is what a check sets.
function partsPrinted($checkLine) { return PHP_EOL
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
  .'    Scheduled check timer     '.$checkLine.PHP_EOL
  .PHP_EOL; }
$whole = PHP_EOL.'Every part that is switched on is ready.'.PHP_EOL.PHP_EOL;
$foundReady = 'Op-Act: The check of coverage on a schedule found every part that is switched on ready.';
$refusal = PHP_EOL.'--app-coverage-scheduled takes no value & no flag. It looks at each part & hands no scanner a file.'.PHP_EOL.PHP_EOL.'  php protectCore.php --app-coverage-scheduled'.PHP_EOL.'  php protectCore.php --app-coverage --probe     Also hands each scanner a file to judge.'.PHP_EOL.PHP_EOL;
$refused = 'WARNING!!! The command --app-coverage-scheduled was refused, because it takes no value & no flag, & one was typed.';
// What was typed.
recordOf(partsOf(rows()), $then, TRUE); gathered(rows(array('ScanCore' => array('State' => 'unable'))), FALSE);
foreach (array('probe', '/home', '0', ' x ') as $typed) {
  quietly();
  check('a value of '.json_encode($typed).' is refused with status 2, & what the command takes is printed', scheduled($typed) === array(2, $refusal) && $TestLog === array($refused), json_encode(scheduled($typed))); }
quietly();
check('--probe is refused the same way, because a check on a schedule hands no scanner a file', scheduled('', TRUE) === array(2, $refusal) && $TestLog === array($refused));
check('a command that was refused looked at nothing, kept nothing & wrote nothing down', $GatherCalls === array() && $EventFacts === array() && field(recordNow(), 'CheckedAt') === $then && field(recordNow(), 'Parts') === partsOf(rows()));
foreach (array(1, 'TRUE', 'yes') as $notTrue) { gathered(rows()); recordOf(partsOf(rows()), $then, TRUE); quietly(); check('--probe was typed only where the handler says TRUE, & '.json_encode($notTrue).' is not that', scheduled('', $notTrue)[0] === 0 && count($GatherCalls) === 1); }
foreach (array('', '   ', NULL) as $nothing) { gathered(rows()); recordOf(partsOf(rows()), $then, TRUE); quietly(); check('a value of '.json_encode($nothing).' is no value', scheduled($nothing)[0] === 0); }
// The parts could not be listed.
recordOf(partsOf(rows()), $then, TRUE); quietly();
gathered(array(), FALSE, array('The Pipeline Core is not loaded, so no pipeline can be run.'), FALSE);
check('where the parts cannot be listed the command says why & exits 2', scheduled() === array(2, PHP_EOL.'What is watching could not be said. The Pipeline Core is not loaded, so no pipeline can be run.'.PHP_EOL.PHP_EOL.'  php protectCore.php -v    Says what is installed & what was refused.'.PHP_EOL.PHP_EOL), json_encode(scheduled()));
quietly(); scheduled();
check('that is a warning of the check\'s own', $TestLog === array('WARNING!!! The check of coverage on a schedule could not say what is watching. The Pipeline Core is not loaded, so no pipeline can be run.'), json_encode($TestLog));
check('nothing was compared, kept or written down, so the next check that can list the parts compares with the last that could', $EventFacts === array() && field(recordNow(), 'CheckedAt') === $then);
foreach (array(1, 'TRUE', NULL) as $notTrue) { gathered(rows(), TRUE, array('Why.'), $notTrue); quietly(); check('the parts were listed only where gatherCoverage() says TRUE, & '.json_encode($notTrue).' is not that', scheduled()[0] === 2); }
// The first check.
noRecord(); quietly(); gathered(rows());
$before = time(); list ($status, $printed) = scheduled(); $after = time();
check('the first check prints every part, says it has no earlier check to compare with, & exits 0', $status === 0 && $printed === partsPrinted('off       -         '.$offNote).'  This check has no earlier one to compare with, so it says nothing of what changed. '.$noneWritten.PHP_EOL.$whole, $status.' '.json_encode($printed));
check('it is logged as a warning, & then as a check that found every part ready', $TestLog === array('WARNING!!! A check of coverage on a schedule had no earlier one to compare with, so it said nothing of what changed. '.$noneWritten, $foundReady), json_encode($TestLog));
check('it keeps one event, coverage.baseline', count($EventFacts) === 1 && $EventFacts[0]['Kind'] === 'coverage.baseline' && $EventFacts[0]['Detail']['Parts'] === partsOf(rows()));
check('it writes down what it saw, once the event is kept', $RecordAtEvent === array('no record') && field(recordNow(), 'Parts') === partsOf(rows()) && field(recordNow(), 'Whole') === TRUE && field(recordNow(), 'CheckedAt') >= $before && field(recordNow(), 'CheckedAt') <= $after);
check('gatherCoverage() is asked once, to look & to try nothing', $GatherCalls === array(FALSE), json_encode($GatherCalls));
// The next check, with nothing changed.
recordOf(partsOf(rows()), $then, TRUE); quietly(); gathered(rows());
list ($status, $printed) = scheduled();
$nothingChanged = '  No part has stopped watching, & none has begun to, since the last check, on '.$thenText.'.'.PHP_EOL;
check('a check that finds nothing changed says so, with when the last check looked, & exits 0', $status === 0 && $printed === partsPrinted('off       -         '.$offNote).$nothingChanged.$whole, $status.' '.json_encode($printed));
check('it is logged as a check that found every part ready, & is no warning', $TestLog === array($foundReady));
check('it keeps no event, & writes down when it looked', $EventFacts === array() && field(recordNow(), 'CheckedAt') > $then && field(recordNow(), 'Parts') === partsOf(rows()));
// The document shows what is printed. What it shows is read out of it here, so the two cannot come apart.
recordOf(partsOf(rows(array('Scheduled check' => array('State' => 'ready')))), $then, TRUE); quietly();
$readyNote = $looking.' systemd runs it next on Thu 2026-12-03 21:00:00 UTC. It last looked '.$thenText.' & found coverage whole.';
gathered(rows(array('Scheduled check' => array('State' => 'ready', 'Note' => $readyNote))));
list ($status, $printed) = scheduled();
$shown = '';
if (preg_match('/\nOn a server where only the timer of the check is enabled, & nothing has changed:\n(.*?)\nA part that stopped watching has a line where that one is,/s', $document, $found) === 1) foreach (explode("\n", $found[1]) as $line) $shown .= (strpos($line, '  ') === 0 ? substr($line, 2) : $line).PHP_EOL;
check('a check whose own timer is ready prints its row, & that nothing changed', $status === 0 && $printed === partsPrinted('ready     -         '.$readyNote).$nothingChanged.$whole, $status.' '.json_encode($printed));
// From v0.0.9 the versions the document shows are the ones this tree ships, & each is read out of the file that declares it.
// The rows above keep the versions they always had, so the same check is made once more with what the tree ships in their place.
$ships = shippedVersions($tree);
check('each version this tree ships is read out of the file that declares it', count($ships) === 5 && count(preg_grep('/^[0-9]+\.[0-9]+\.[0-9]+(r|ur)?$/', $ships)) === 5, json_encode($ships));
recordOf(partsOf(rows(array('Scheduled check' => array('State' => 'ready')))), $then, TRUE); quietly(); $EngineApplicationVersion = $ships['HRProtect'];
gathered(rows(array('ScanCore' => array('Version' => $ships['ScanCore']), 'ClamAV' => array('Version' => $ships['ClamAV']), 'Quarantine' => array('Version' => $ships['Quarantine']), 'Event Core' => array('Version' => $ships['Event Core']), 'Scheduled check' => array('State' => 'ready', 'Note' => $readyNote))));
list ($status, $printedAsShipped) = scheduled();
$EngineApplicationVersion = '0.0.8';
check('ABOUT_COVERAGE.txt shows exactly what such a check prints, with the versions this tree ships', $status === 0 && $shown !== '' && $shown === $printedAsShipped, json_encode(array($shown, $printedAsShipped)));
timer(TRUE, TRUE, TRUE, TRUE, 'Thu 2026-12-03 21:00:00 UTC'); recordOf(partsOf(rows()), $then, TRUE);
check('& the row it shows is the one checkCoverageRow() makes of such a timer & such a record', checkCoverageRow()['Note'] === $readyNote && checkCoverageRow()['State'] === 'ready');
// A part stopped watching.
$unableNote = 'A tool it cannot run without is not on this server. Run  --setup --check-depends .';
recordOf(partsOf(rows(array('ClamAV' => array('State' => 'ready')))), $then, TRUE); quietly();
gathered(rows(array('ClamAV' => array('State' => 'unable', 'Note' => $unableNote))), FALSE);
list ($status, $printed) = scheduled();
$lostLine = 'ClamAV stopped watching. It was ready at the last check, on '.$thenText.', & is unable. '.$unableNote;
check('a part that stopped watching has a line of its own, coverage is said not to be whole, & the command exits 1', $status === 1 && strpos($printed, PHP_EOL.PHP_EOL.'  '.$lostLine.PHP_EOL.PHP_EOL.'Coverage is not whole. ClamAV is unable.'.PHP_EOL.PHP_EOL) === strlen($printed) - strlen(PHP_EOL.PHP_EOL.'  '.$lostLine.PHP_EOL.PHP_EOL.'Coverage is not whole. ClamAV is unable.'.PHP_EOL.PHP_EOL) && strpos($printed, 'No part has stopped') === FALSE && strpos($printed, 'Every part that is switched on') === FALSE, $status.' '.json_encode($printed));
check('each is a warning: the part that stopped, & coverage that is not whole', $TestLog === array('WARNING!!! A part stopped watching. ClamAV was ready at the last check of coverage, on '.$thenText.', & is unable. '.$unableNote, 'WARNING!!! The check of coverage on a schedule found coverage not whole. ClamAV is unable.'), json_encode($TestLog));
check('the part is one event, coverage.lost, kept while the record still held it as ready', count($EventFacts) === 1 && $EventFacts[0] === eventOf('coverage.lost', 1, 'high', $lostLine, 'ClamAV', 'ready', 'unable', $unableNote, $then) && json_decode($RecordAtEvent[0], TRUE)['Parts'][1] === array('Part' => 'ClamAV', 'State' => 'ready'), json_encode($EventFacts));
check('what is written down afterwards holds it as unable, & coverage as not whole', field(recordNow(), 'Parts')[1] === array('Part' => 'ClamAV', 'State' => 'unable') && field(recordNow(), 'Whole') === FALSE);
// The check after that. The part is said to have stopped once, & coverage that is not whole each time.
$since = field(recordNow(), 'CheckedAt'); quietly();
list ($status, $printed) = scheduled();
check('the next check says the part stopped no second time, & still exits 1', $status === 1 && strpos($printed, 'ClamAV stopped watching') === FALSE && strpos($printed, '  No part has stopped watching, & none has begun to, since the last check, on '.date('F j, Y, g:i a', $since).'.'.PHP_EOL.PHP_EOL.'Coverage is not whole. ClamAV is unable.'.PHP_EOL.PHP_EOL) !== FALSE, $status.' '.json_encode($printed));
check('coverage that is not whole is a warning each time, & no event', $TestLog === array('WARNING!!! The check of coverage on a schedule found coverage not whole. ClamAV is unable.') && $EventFacts === array());
// It is watching again.
recordOf(partsOf(rows(array('ClamAV' => array('State' => 'unable')))), $then, FALSE); quietly();
gathered(rows(array('ClamAV' => array('State' => 'ready', 'Note' => 'Every scanner is the default, so a scan runs it.'))));
list ($status, $printed) = scheduled();
check('a part that is watching again has a line, & the command exits 0', $status === 0 && substr($printed, -strlen(PHP_EOL.'  ClamAV is watching. It was unable at the last check, on '.$thenText.', & is ready.'.PHP_EOL.$whole)) === PHP_EOL.'  ClamAV is watching. It was unable at the last check, on '.$thenText.', & is ready.'.PHP_EOL.$whole, $status.' '.json_encode($printed));
check('it is a warning, & then a check that found every part ready', $TestLog === array('WARNING!!! A part is watching that was not. ClamAV was unable at the last check of coverage, on '.$thenText.', & is ready.', $foundReady), json_encode($TestLog));
check('& one event, coverage.gained', count($EventFacts) === 1 && $EventFacts[0]['Kind'] === 'coverage.gained' && $EventFacts[0]['Severity'] === 'info' && $EventFacts[0]['Subject'] === array('Part' => 'ClamAV'));
// A part that was switched off, & one that was taken out of the contract, with coverage still whole.
recordOf(partsOf(rows(array('Alpha' => array('State' => 'ready', 'Category' => 1)))), $then, TRUE); quietly();
gathered(rows(array('Quarantine' => array('State' => 'off', 'Note' => 'config.php says every file a scan finds is reported & left where it is.'))));
list ($status, $printed) = scheduled();
check('a part somebody switched off & one that is no longer listed each stopped watching, & the command exits 0 where coverage is whole', $status === 0 && substr($printed, -strlen('  Quarantine stopped watching. It was ready at the last check, on '.$thenText.', & is off. config.php says every file a scan finds is reported & left where it is.'.PHP_EOL.'  Alpha stopped watching. It was ready at the last check, on '.$thenText.', & is no longer a part of this installation.'.PHP_EOL.$whole)) === '  Quarantine stopped watching. It was ready at the last check, on '.$thenText.', & is off. config.php says every file a scan finds is reported & left where it is.'.PHP_EOL.'  Alpha stopped watching. It was ready at the last check, on '.$thenText.', & is no longer a part of this installation.'.PHP_EOL.$whole, $status.' '.json_encode($printed));
check('each is a warning & an event of medium severity, in the order they are printed', count($TestLog) === 3 && $TestLog[2] === $foundReady && array_column($EventFacts, 'Severity') === array('medium', 'medium') && array_column($EventFacts, 'Kind') === array('coverage.lost', 'coverage.lost') && $EventFacts[1]['Subject'] === array('Part' => 'Alpha') && $EventFacts[1]['Category'] === 4, json_encode($TestLog));
check('a part that is no longer listed is no longer written down', field(recordNow(), 'Parts') === partsOf(rows(array('Quarantine' => array('State' => 'off')))));
// What else gatherCoverage() said.
recordOf(partsOf(rows()), $then, TRUE); quietly();
gathered(rows(array('ScanCore' => array('State' => 'off', 'Note' => 'It is not the default scanner.'))), FALSE, array('No scanner is ready for a scan that names none. --Default Virus Scanner-- in config.php is none.', "A second\x1b[2J note."));
list ($status, $printed) = scheduled();
check('what else there is to say is printed below the parts, made printable, above what changed', $status === 1 && strpos($printed, PHP_EOL.PHP_EOL.'  No scanner is ready for a scan that names none. --Default Virus Scanner-- in config.php is none.'.PHP_EOL.'  A second?[2J note.'.PHP_EOL.'  ScanCore stopped watching.') !== FALSE && substr($printed, -strlen(PHP_EOL.'Coverage is not whole.'.PHP_EOL.PHP_EOL)) === PHP_EOL.'Coverage is not whole.'.PHP_EOL.PHP_EOL, $status.' '.json_encode($printed));
check('& is in the warning that coverage is not whole, where no part is named', $TestLog[1] === 'WARNING!!! The check of coverage on a schedule found coverage not whole. No scanner is ready for a scan that names none. --Default Virus Scanner-- in config.php is none. A second?[2J note.', json_encode($TestLog));
foreach (array(1, 'TRUE', NULL) as $notTrue) { recordOf(partsOf(rows()), $then, TRUE); gathered(rows(), $notTrue); quietly(); check('coverage is whole only where gatherCoverage() says TRUE, & '.json_encode($notTrue).' is not that', scheduled()[0] === 1 && $TestLog === array('WARNING!!! The check of coverage on a schedule found coverage not whole.') && field(recordNow(), 'Whole') === FALSE, json_encode($TestLog)); }
// A record that is not believed.
writeRecord('{"Record":1,"CheckedAt":'.$then.',"Whole":true,"Parts":[{"Part":"ScanCore","State":"gone"}]}'); quietly(); gathered(rows());
list ($status, $printed) = scheduled();
check('a check that does not believe what the last one wrote down says so, as a check with no earlier one', $status === 0 && strpos($printed, PHP_EOL.'  This check has no earlier one to compare with, so it says nothing of what changed. '.$unbelieved.PHP_EOL) !== FALSE && $TestLog[0] === 'WARNING!!! A check of coverage on a schedule had no earlier one to compare with, so it said nothing of what changed. '.$unbelieved && $EventFacts[0]['Kind'] === 'coverage.baseline' && $EventFacts[0]['Detail']['Notice'] === $unbelieved, json_encode($TestLog));
check('& writes a record over it that the next check believes', readCoverageRecord()[0] === TRUE && readCoverageRecord()[1]['Parts'] === statesOf(rows()));
// What it saw could not be written down. The events are kept all the same, & the next check keeps them again.
recordOf(partsOf(rows()), $then, TRUE); chmod($ScanWorkLoc, 0750); clearstatcache(TRUE); quietly();
gathered(rows(array('ScanCore' => array('State' => 'refused', 'Note' => 'It reports no version.'))), FALSE);
list ($status, $printed) = scheduled();
$notWritten = 'WARNING!!! What the check of coverage on a schedule saw could not be written down, so the next check says again what this one said had changed. '.$ScanWorkLoc.' can be opened by an account other than root. Run -fp as root.';
check('a check that cannot write down what it saw says so, & exits as coverage stands', $status === 1 && $TestLog === array('WARNING!!! A part stopped watching. ScanCore was ready at the last check of coverage, on '.$thenText.', & is refused. It reports no version.', $notWritten, 'WARNING!!! The check of coverage on a schedule found coverage not whole. ScanCore is refused.'), json_encode($TestLog));
check('the event was kept, & the record is the one before', count($EventFacts) === 1 && $EventFacts[0]['Kind'] === 'coverage.lost' && field(recordNow(), 'CheckedAt') === $then && field(recordNow(), 'Parts') === partsOf(rows()));
quietly(); list ($status, $printed) = scheduled();
check('so the next check finds the change again & keeps its event again: a change is kept once at least', $status === 1 && count($EventFacts) === 1 && $EventFacts[0]['Kind'] === 'coverage.lost' && $EventFacts[0]['Detail']['LastCheckedAt'] === $then && strpos($printed, 'ScanCore stopped watching.') !== FALSE);
chmod($ScanWorkLoc, 0700); clearstatcache(TRUE);
quietly(); scheduled(); quietly(); list ($status, $printed) = scheduled();
check('once the record can be written it is said no more', $EventFacts === array() && strpos($printed, 'ScanCore stopped watching') === FALSE && field(recordNow(), 'Parts')[0] === array('Part' => 'ScanCore', 'State' => 'refused'));
// An event that could not be kept. Nothing is done differently because of it.
recordOf(partsOf(rows()), $then, TRUE); quietly(); $EventAnswer = FALSE;
gathered(rows(array('Event Core' => array('State' => 'unable', 'Note' => 'Its folder is not root\'s alone.'))), FALSE);
list ($status, $printed) = scheduled();
check('a check whose event could not be kept prints, logs, exits & writes down what it saw all the same', $status === 1 && strpos($printed, '  Event Core stopped watching.') !== FALSE && count($TestLog) === 2 && field(recordNow(), 'Parts')[3] === array('Part' => 'Event Core', 'State' => 'unable'));
$EventAnswer = TRUE;
// The version it names is the one the Engine was handed, made printable.
recordOf(partsOf(rows()), $then, TRUE); gathered(rows()); $EngineApplicationVersion = "0.0.8\x1b[2J"; quietly();
check('the version in the first line is made printable', strpos(scheduled()[1], PHP_EOL.'What is watching, as HRProtect 0.0.8?[2J stands on this server.'.PHP_EOL) === 0);
$EngineApplicationVersion = '0.0.8';
// Text that is long is cut where the command prints it & where it logs it. A survivor of Documentation/Build/Tests/hrprotect-mutate.py showed that no check had handed any over.
recordOf(partsOf(rows()), $then, TRUE); gathered(rows(), FALSE, array(str_repeat('a', 1500), str_repeat('b', 1500))); $EngineApplicationVersion = str_repeat('9', 1500); quietly();
list ($status, $printed) = scheduled();
check('a version longer than 1000 bytes is cut in the first line', strpos($printed, PHP_EOL.'What is watching, as HRProtect '.str_repeat('9', 1000).'... stands on this server.'.PHP_EOL) === 0, substr($printed, 0, 60));
check('each note longer than 1000 bytes is cut where it is printed', strpos($printed, PHP_EOL.'  '.str_repeat('a', 1000).'...'.PHP_EOL.'  '.str_repeat('b', 1000).'...'.PHP_EOL) !== FALSE);
check('& the notes are cut together at 1000 bytes where they are logged', $status === 1 && $TestLog === array('WARNING!!! The check of coverage on a schedule found coverage not whole. '.str_repeat('a', 1000).'...'), json_encode(array_map('strlen', $TestLog)));
gathered(rows(), TRUE, array(str_repeat('c', 1500)), FALSE); quietly();
list ($status, $printed) = scheduled();
check('& where the parts were not listed, in what is printed & in what is logged', $status === 2 && strpos($printed, 'What is watching could not be said. '.str_repeat('c', 1000).'...'.PHP_EOL) !== FALSE && $TestLog === array('WARNING!!! The check of coverage on a schedule could not say what is watching. '.str_repeat('c', 1000).'...'), json_encode(array_map('strlen', $TestLog)));
$EngineApplicationVersion = '0.0.8';

finish('test_hrprotect_check');
