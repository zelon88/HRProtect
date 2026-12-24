<?php
// HRProtect v1.0.1 on the HRProprietary Engine v5.1.7. The unit suite of HRProtect's own commands on a schedule.
// It holds the scan on a schedule: the two timers HRProtect asks the Engine for, the paths a run reads, what a run does & writes down,
// & where --app-coverage says the schedule stands.
// Until v0.0.9 it held the Engine's half as well, its sections 1 to 8: what a timer may be named, what a record is held to, the two units
// written for one, how they are installed & written again, & what is asked of systemd about one. The Engine took those, & they are its
// Documentation/Build/Tests/test_schedule-cli.php, which is run from the root of this application. The sections here keep their numbers.
//
//   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_hrprotect_schedule-cli.php /path/to/HRProtect
//
// systemd is not running where this runs, & nothing here asks it anything. exec() is a stand-in in the namespace the Engine's
// functions are lifted into. It answers what a check set, & keeps what it was asked. It runs one command for real, & only where
// a check says it may: systemd-analyze calendar, which reads a calendar & changes nothing. Any other command stops the suite.
// One section has systemd-analyze verify read the units, where it is installed & can verify a unit here at all. It only reads.
// The folder units are written into is a folder of the suite's own, beneath its scratch folder, which systemdUnitFolder() is
// stood in for to name. No test writes to /etc, which is read only here, & no test has had systemd start a unit.
// A scan is a stand-in here. Documentation/Build/Tests/test_hrprotect_detach-cli.php runs --app-scan-scheduled with the real scan, the real lock & the real folders.
// From v0.0.8 HRProtect asks for a second timer, of the check of coverage, which is the first of the confined reach. Section 9 holds its two units
// to the letter as well. Documentation/Build/Tests/test_hrprotect_check-cli.php holds what the command that timer runs does.
// Section 14 holds the checks of the scan on a schedule that Documentation/Build/Tests/hrprotect-mutate.py showed to be missing.
// The suite removes nothing. The kernel's writeFileWithoutFollowing() renames a file it finished & removes one it could not finish,
// which is what is under test, & every file it is handed is beneath the scratch folder.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

// The library is the Engine's own, from v0.0.9, & it is the one the tree under test carries, so a suite is held to the Engine it tests.
$treeNamed = isset($argv[1]) ? (string)$argv[1] : '';
if ($treeNamed === '' or !is_file($treeNamed.'/Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Name the tree of HRProtect to test, from the filesystem root. See Documentation/Build/Tests/README_HRPROTECT.txt.'.PHP_EOL); exit(64); }
require $treeNamed.'/Documentation/Build/Tests/testlib-cli.php';

$tree = testTree($treeNamed);
requireContainment();

// What the kernel, the Engine & protectCore.php would have set before any of these functions ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$RunningAsRoot = TRUE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$base = makeFolder(scratchPath('schedule'), 0755);

// The stand-ins for the Engine. Each answers what a check set, & keeps what it was asked.
$Located = array(); $LocateCalls = array();
function locateDependency($binaryName) { global $Located, $LocateCalls; $LocateCalls[] = $binaryName; return isset($Located[$binaryName]) ? $Located[$binaryName] : ''; }
function engineApplicationSlug() { return 'hrprotect'; }
function engineApplicationName() { return 'HRProtect'; }
function engineApplicationEntryPoint() { return 'protectCore.php'; }
$EntryFolder = '/DATA/HRProtect/Application';
function serviceEntryFolder() { global $EntryFolder; return $EntryFolder; }
$Systemd = array(TRUE, 'systemd is running & systemctl is available.');
function systemdIsUsable() { global $Systemd; return $Systemd; }

// What exec() is where the Engine's functions are lifted. A check sets what a command answers, by a part of the command.
// One command may be run for real, systemd-analyze calendar, & only where a check names the program. Nothing else is ever run.
$ExecCalls = array(); $ExecAnswers = array(); $ExecMayRun = '';
function hookedExec($command, &$output, &$resultCode) {
  global $ExecCalls, $ExecAnswers, $ExecMayRun;
  $ExecCalls[] = $command;
  foreach ($ExecAnswers as $part => $answer) {
    if (strpos($command, $part) === FALSE) continue;
    if (!is_array($output)) $output = array();
    foreach ($answer[0] as $line) $output[] = $line;
    $resultCode = $answer[1];
    return count($answer[0]) > 0 ? $answer[0][count($answer[0]) - 1] : ''; }
  if ($ExecMayRun !== '' && strpos($command, escapeshellarg($ExecMayRun).' calendar ') === 0) return \exec($command, $output, $resultCode);
  testStop('The code under test ran "'.$command.'", & this suite runs no such command.'); }
eval('namespace hooked; function exec($command, &$output = NULL, &$resultCode = NULL) { return \hookedExec($command, $output, $resultCode); }');

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'printableText', 'sanitizePath', 'pathIsTrustedByRoot', 'findAccountDatabaseEntry', 'identifyRunningAccount', 'folderIsHeldForRoot', 'writeFileWithoutFollowing', 'readFileWithoutFollowing', 'temporaryPathBeside'), array('rename', 'unlink'));
liftFunctions($tree.'/Resources/Engine/engine.php', array('systemdUnitFolder', 'applicationTimerNameIsValid'), array());
liftFunctionsInto('hooked', $tree.'/Resources/Engine/Cores/setupCore.php', array('applicationCalendarIsReadable', 'examineApplicationTimer', 'readApplicationTimers', 'generateApplicationTimer', 'writeApplicationTimer', 'installApplicationTimers'), array('exec'));
liftFunctions($tree.'/Resources/Engine/engine.php', array('claimPrivateFolder'), array());
liftFunctions($tree.'/protectCore.php', array('applicationTimers', 'scheduledScanPaths', 'saveScheduleRecord', 'readScheduleRecord', 'scheduleCoverageRow'), array());
liftFunctionsInto('hooked', $tree.'/protectCore.php', array('runScheduledScanCommand'), array());
// A stand-in is made for a function that exists, so the three a scan on a schedule calls are defined here first.
$ScanPlan = $ScanCalls = $ResolveCalls = $EventFacts = array();
$Scanners = array(TRUE, array('alpha'), '');
$Unusable = array();
function resolveScanners($requestedScanner) { global $Scanners, $ResolveCalls; $ResolveCalls[] = array('scanners', $requestedScanner); return $Scanners; }
function resolveScanTarget($requestedPath) { global $Unusable, $ResolveCalls; $ResolveCalls[] = array('target', $requestedPath); return in_array($requestedPath, $Unusable, TRUE) ? array(FALSE, '', $requestedPath.' does not exist.') : array(TRUE, $requestedPath, ''); }
// A scan here is what a check planned for it: the status it ends with, whether it was told to stop & the signal it was sent.
function performScan($targetPath, $scannerNames, $workerIdentifier) {
  global $ScanPlan, $ScanCalls, $ScanWasToldToStop, $ScanSignalReceived;
  $ScanCalls[] = array($targetPath, $scannerNames, $workerIdentifier);
  $planned = array_shift($ScanPlan);
  if (!is_array($planned)) testStop('A scan was run that no check planned.');
  $ScanWasToldToStop = $planned[1]; $ScanSignalReceived = $planned[2];
  return $planned[0]; }
function noteEvent($eventFacts) { global $EventFacts; $EventFacts[] = $eventFacts; return TRUE; }
standInFor('hooked', array('systemdUnitFolder', 'writeFileWithoutFollowing', 'saveScheduleRecord'));

// Where units are written here, which a check may change. Every check sets its hooks through this, so the folder is always the suite's own.
$UnitFolder = makeFolder($base.'/units', 0755);
function hooks($more = array()) { return setHooks(array_merge(array('systemdUnitFolder' => function ($arguments, $count) { global $UnitFolder; return array('answer', $UnitFolder); }), $more)); }
// Begins the list of what was run, located & logged again.
function quietly() { global $TestLog, $ExecCalls, $LocateCalls; $TestLog = $ExecCalls = $LocateCalls = array(); }
// Runs a function & hands back what it returned & what it printed.
function printing($callable) { $arguments = func_get_args(); array_shift($arguments); ob_start(); $returned = call_user_func_array($callable, $arguments); $printed = (string)ob_get_clean(); return array($returned, $printed); }
// A line of what an installer prints: a word in a column of twelve, & what it says.
function line($word, $text) { return '  '.str_pad($word, 12).$text.PHP_EOL; }
// A record a provider would return, with one field as a check asks.
function record($changes = array()) { return array_merge(array('Description' => 'Scheduled scan', 'Argument' => '--app-scan-scheduled', 'Calendar' => 'daily', 'Document' => 'ABOUT_SCANNING.txt', 'Reach' => 'host', 'Success' => array(1)), $changes); }
function without($field) { $record = record(); unset($record[$field]); return $record; }
$accepted = record();
hooks();


// What the Engine writes for a timer, to the letter. These were section 5 of this suite until v0.0.9, when the Engine took the sections that
// hold its own functions as Documentation/Build/Tests/test_schedule-cli.php. HRProtect's own two timers are still held to them here, in section 9.
$analyze = (is_file('/usr/bin/systemd-analyze') && is_executable('/usr/bin/systemd-analyze')) ? '/usr/bin/systemd-analyze' : '';
$serviceHead = '# / -----------------------------------------------------------------------------------'.PHP_EOL
  .'# / HRProtect Scheduled scan. Written by --setup --install-service.'.PHP_EOL
  .'# / Do not edit this by hand. Re-run the command above, or -fp, to rewrite it.'.PHP_EOL
  .'# /'.PHP_EOL
  .'# / This runs as root & is started ONLY by hrprotect-scan.timer. It runs one command'.PHP_EOL
  .'# / of HRProtect\'s own & exits. It opens no socket & accepts nothing from anywhere.'.PHP_EOL
  .PHP_EOL
  .'[Unit]'.PHP_EOL
  .'Description=HRProtect Scheduled scan'.PHP_EOL;
$serviceDocument = 'Documentation=file:/DATA/HRProtect/Application/Documentation/ABOUT_SCANNING.txt'.PHP_EOL;
$serviceMiddle = 'After=local-fs.target'.PHP_EOL
  .PHP_EOL
  .'[Service]'.PHP_EOL
  .'# / It wakes, works & exits. Nothing stays resident.'.PHP_EOL
  .'Type=oneshot'.PHP_EOL
  .'User=root'.PHP_EOL
  .'Group=root'.PHP_EOL
  .'ExecStart=/usr/bin/php /DATA/HRProtect/Application/protectCore.php --app-scan-scheduled'.PHP_EOL
  .'# / The command runs for as long as its work takes. Nothing here ends it but the command.'.PHP_EOL
  .'TimeoutStartSec=infinity'.PHP_EOL;
$serviceSuccess = '# / Each of these exit statuses means the command did its work, as 0 does.'.PHP_EOL
  .'SuccessExitStatus=1'.PHP_EOL;
$serviceHost = '# / This command reaches the whole host, as its application asked. Nothing is hidden'.PHP_EOL
  .'# / from it & nothing is taken from it, so it runs as it does for root at a terminal.'.PHP_EOL;
$serviceConfined = '# / A root process is confined, as the Environment Manager\'s is.'.PHP_EOL
  .'NoNewPrivileges=yes'.PHP_EOL
  .'PrivateTmp=yes'.PHP_EOL
  .'ProtectHome=yes'.PHP_EOL
  .'RestrictSUIDSGID=yes'.PHP_EOL;
$serviceTail = PHP_EOL
  .'[Install]'.PHP_EOL
  .'# / Deliberately empty of WantedBy. The TIMER is what an administrator enables.'.PHP_EOL
  .'# / Enabling this service on its own would run the command once at boot & never again.'.PHP_EOL;
$timerHead = '# / -----------------------------------------------------------------------------------'.PHP_EOL
  .'# / HRProtect Scheduled scan timer. Written by --setup --install-service.'.PHP_EOL
  .'# / Do not edit this by hand. Re-run the command above, or -fp, to rewrite it.'.PHP_EOL
  .'# /'.PHP_EOL
  .'# / Enable it with:  sudo systemctl enable --now hrprotect-scan.timer'.PHP_EOL
  .'# / See when it runs next with:  systemctl list-timers hrprotect-scan.timer'.PHP_EOL
  .'# / See what its last run said with:  sudo journalctl -u hrprotect-scan.service'.PHP_EOL
  .PHP_EOL
  .'[Unit]'.PHP_EOL
  .'Description=HRProtect Scheduled scan timer'.PHP_EOL;
function timerTail($calendar) { return PHP_EOL
  .'[Timer]'.PHP_EOL
  .'OnCalendar='.$calendar.PHP_EOL
  .'# / A host that was off runs the pass it missed rather than skipping it silently.'.PHP_EOL
  .'Persistent=true'.PHP_EOL
  .'# / Every installation on a fleet would otherwise wake on the same second.'.PHP_EOL
  .'RandomizedDelaySec=300'.PHP_EOL
  .'Unit=hrprotect-scan.service'.PHP_EOL
  .PHP_EOL
  .'[Install]'.PHP_EOL
  .'WantedBy=timers.target'.PHP_EOL; }
$hostService = $serviceHead.$serviceDocument.$serviceMiddle.$serviceSuccess.$serviceHost.$serviceTail;
$hostTimer = $timerHead.$serviceDocument.timerTail('daily');
// What an Engine that could not ask systemd says of a timer. Last, Result & Status are from the Engine's v5.1.0.
$none = array('Installed' => FALSE, 'Enabled' => FALSE, 'Active' => FALSE, 'Next' => '', 'Last' => '', 'Result' => '', 'Status' => '');


// 9. HRProtect's own timers. The Engine accepts each as it is, & these are the units an installation is written.
$Located = array('php' => '/usr/bin/php'); $ScheduledScanCalendar = 'daily'; $ScheduledCoverageCalendar = 'hourly';
$asked = array('Description' => 'Coverage check', 'Argument' => '--app-coverage-scheduled', 'Calendar' => 'hourly', 'Document' => 'ABOUT_COVERAGE.txt', 'Reach' => 'confined');
$acceptedCheck = array_merge($asked, array('Success' => array()));
check('there are two timers, & the first is the scan on a schedule, which runs --app-scan-scheduled with the reach of the host', applicationTimers() === array('scan' => array('Description' => 'Scheduled scan', 'Argument' => '--app-scan-scheduled', 'Calendar' => 'daily', 'Document' => 'ABOUT_SCANNING.txt', 'Reach' => 'host', 'Success' => array(1)), 'coverage' => $asked), json_encode(applicationTimers()));
check('the second, from v0.0.8, is the check of coverage, which runs --app-coverage-scheduled, is confined & names no status but 0 a success', applicationTimers()['coverage'] === $asked && !isset(applicationTimers()['coverage']['Success']) && count(applicationTimers()) === 2);
$ScheduledCoverageCalendar = '*:0/15';
check('its calendar is whatever --Scheduled Coverage Calendar-- holds, & the calendar of the scan is not', applicationTimers()['coverage']['Calendar'] === '*:0/15' && applicationTimers()['scan']['Calendar'] === 'daily');
foreach (array(NULL, 7, array('hourly'), TRUE) as $notText) {
  $ScheduledCoverageCalendar = $notText;
  check('a calendar of the check that is '.json_encode($notText).' is handed over as no calendar, for the Engine to fall back from', applicationTimers()['coverage']['Calendar'] === '' && applicationTimers()['scan']['Calendar'] === 'daily'); }
$ScheduledCoverageCalendar = 'hourly';
$ScheduledScanCalendar = 'Sun 03:00';
check('its calendar is whatever --Scheduled Scan Calendar-- holds', applicationTimers()['scan']['Calendar'] === 'Sun 03:00');
foreach (array(NULL, 7, array('daily'), TRUE) as $notText) {
  $ScheduledScanCalendar = $notText;
  check('a calendar that is '.json_encode($notText).' is handed over as no calendar, for the Engine to fall back from', applicationTimers()['scan']['Calendar'] === ''); }
$ScheduledScanCalendar = 'daily'; $EngineTimerProvider = 'applicationTimers'; quietly();
check('the Engine accepts each whole, with nothing to say', \hooked\readApplicationTimers() === array(TRUE, array('scan' => $accepted, 'coverage' => $acceptedCheck), array()) && $TestLog === array(), json_encode($TestLog));
list ($built, $service, $timer, $notice) = \hooked\generateApplicationTimer('scan', \hooked\readApplicationTimers()[1]['scan']);
check('the service an installation is written is the host unit of section 5: root, one command, status 1 a success & nothing hidden', $built === TRUE && $service === $hostService);
check('& its timer runs daily until config.php says otherwise', $timer === $hostTimer);
check('the document its units name is one the tree holds', is_file($tree.'/Documentation/ABOUT_SCANNING.txt'));
// The units of the check of coverage. They are those of section 5 with its name, its command & its document, & with what a confined unit carries.
function ofTheCheck($unitText) { return str_replace(array('Scheduled scan', 'hrprotect-scan.', '--app-scan-scheduled', 'ABOUT_SCANNING.txt'), array('Coverage check', 'hrprotect-coverage.', '--app-coverage-scheduled', 'ABOUT_COVERAGE.txt'), $unitText); }
$checkService = ofTheCheck($serviceHead.$serviceDocument.$serviceMiddle.$serviceConfined.$serviceTail);
$checkTimer = ofTheCheck($timerHead.$serviceDocument.timerTail('hourly'));
quietly();
list ($built, $service, $timer, $notice) = \hooked\generateApplicationTimer('coverage', \hooked\readApplicationTimers()[1]['coverage']);
check('the service of the check is the confined unit: root, one command, no status but 0 a success, no new privilege, a /tmp of its own & no home folder', $built === TRUE && $notice === '' && $TestLog === array() && $service === $checkService, $service);
check('it says so in these lines', strpos($service, PHP_EOL.'ExecStart=/usr/bin/php /DATA/HRProtect/Application/protectCore.php --app-coverage-scheduled'.PHP_EOL) !== FALSE && strpos($service, PHP_EOL.'NoNewPrivileges=yes'.PHP_EOL.'PrivateTmp=yes'.PHP_EOL.'ProtectHome=yes'.PHP_EOL.'RestrictSUIDSGID=yes'.PHP_EOL) !== FALSE && strpos($service, 'SuccessExitStatus') === FALSE && strpos($service, PHP_EOL.'Description=HRProtect Coverage check'.PHP_EOL.'Documentation=file:/DATA/HRProtect/Application/Documentation/ABOUT_COVERAGE.txt'.PHP_EOL) !== FALSE);
check('& its timer runs hourly until config.php says otherwise, & starts that service', $timer === $checkTimer && strpos($timer, PHP_EOL.'OnCalendar=hourly'.PHP_EOL) !== FALSE && strpos($timer, PHP_EOL.'Unit=hrprotect-coverage.service'.PHP_EOL) !== FALSE && strpos($timer, 'sudo systemctl enable --now hrprotect-coverage.timer') !== FALSE, $timer);
check('the document its units name is one the tree holds as well', is_file($tree.'/Documentation/ABOUT_COVERAGE.txt'));
$ScheduledCoverageCalendar = 'hourly%H'; quietly();
list ($named, $timers, $notices) = \hooked\readApplicationTimers();
check('a calendar of the check that holds what a unit would read as its own falls back to daily, which is the Engine\'s to choose, & that is said', $timers['coverage']['Calendar'] === 'daily' && $timers['scan']['Calendar'] === 'daily' && $notices === array('The calendar of the timer coverage, hourly%H, is not one systemd reads, so the timer runs daily.') && $TestLog === array('WARNING!!! The calendar of the timer coverage, hourly%H, is not one systemd reads, so the timer runs daily.'), json_encode($notices));
$ScheduledCoverageCalendar = 'hourly';
$ScheduledScanCalendar = "daily\nExecStart=/bin/sh"; quietly();
list ($named, $timers, $notices) = \hooked\readApplicationTimers();
check('a calendar an administrator mistyped never reaches a unit, & the timer still runs', $timers['scan']['Calendar'] === 'daily' && count($notices) === 1 && count($TestLog) === 1);
$ScheduledScanCalendar = 'daily';
// systemd-analyze reads both units, where it can verify a unit here at all. A unit it knows to be wrong shows whether it can.
$UnitFolder = makeFolder($base.'/units-verified', 0755); hooks();
$realPhp = (preg_match('/^\/[A-Za-z0-9_.\/-]+$/D', PHP_BINARY) === 1) ? PHP_BINARY : '';
if ($analyze === '' or $realPhp === '') print('  SKIPPED  having systemd-analyze verify the units, because it is not installed here or PHP is at a path a unit cannot carry'.PHP_EOL);
else {
  $Located = array('php' => $realPhp);
  list ($built, $realService, $realTimer, $notice) = \hooked\generateApplicationTimer('scan', $accepted);
  \hooked\writeApplicationTimer('scan', $realService, $realTimer);
  $wrongFolder = makeFolder($base.'/units-wrong', 0755);
  writeScratchFile($wrongFolder.'/hrprotect-scan.service', $realService, 0644);
  writeScratchFile($wrongFolder.'/hrprotect-scan.timer', str_replace('OnCalendar=daily', 'OnCalendar=every day', $realTimer), 0644);
  list ($rightStatus, $rightSaid) = runCommand(array($analyze, 'verify', $UnitFolder.'/hrprotect-scan.timer'));
  list ($wrongStatus, $wrongSaid) = runCommand(array($analyze, 'verify', $wrongFolder.'/hrprotect-scan.timer'));
  $mentionsOurs = (strpos($rightSaid, 'hrprotect-scan.service:') !== FALSE or strpos($rightSaid, 'hrprotect-scan.timer:') !== FALSE);
  if ($wrongStatus === 0 or strpos($wrongSaid, 'hrprotect-scan.timer') === FALSE) print('  SKIPPED  having systemd-analyze verify the units, because here it does not fault a timer that is wrong: '.trim(substr($wrongSaid, 0, 200)).PHP_EOL);
  else {
    check('systemd-analyze verify faults a timer whose calendar is wrong, so it can fail here', $wrongStatus !== 0 && strpos($wrongSaid, 'hrprotect-scan.timer') !== FALSE, $wrongSaid);
    check('& finds nothing to fault in the timer & the service an installation is written', !$mentionsOurs, $rightSaid);
    list ($built, $realService, $realTimer, $notice) = \hooked\generateApplicationTimer('coverage', $acceptedCheck);
    \hooked\writeApplicationTimer('coverage', $realService, $realTimer);
    writeScratchFile($wrongFolder.'/hrprotect-coverage.service', str_replace('ProtectHome=yes', 'ProtectHome=perhaps', $realService), 0644);
    writeScratchFile($wrongFolder.'/hrprotect-coverage.timer', $realTimer, 0644);
    list ($rightStatus, $rightSaid) = runCommand(array($analyze, 'verify', $UnitFolder.'/hrprotect-coverage.timer'));
    list ($wrongStatus, $wrongSaid) = runCommand(array($analyze, 'verify', $wrongFolder.'/hrprotect-coverage.timer'));
    check('systemd-analyze verify faults a service of the check whose confinement is mistyped, so it reads those lines', strpos($wrongSaid, 'hrprotect-coverage.service') !== FALSE, $wrongStatus.' '.$wrongSaid);
    check('& finds nothing to fault in the timer & the confined service an installation is written for the check', strpos($rightSaid, 'hrprotect-coverage.service:') === FALSE && strpos($rightSaid, 'hrprotect-coverage.timer:') === FALSE, $rightStatus.' '.$rightSaid); } }
$Located = array();


// 10. The paths of the schedule. They are text with a comma between them, & each is held to what a path may be.
function paths($setting) { global $ScheduledScanPaths; $ScheduledScanPaths = $setting; return scheduledScanPaths(); }
check('no path is set as HRProtect is shipped', paths('') === array(TRUE, array(), array()) && paths('   ') === array(TRUE, array(), array()) && paths(' , ,, ') === array(TRUE, array(), array()));
check('one path is one path', paths('/home') === array(TRUE, array('/home'), array()));
check('several are read in their order, without the spaces around each', paths('/home, /var/www ,/srv/my files,  /opt') === array(TRUE, array('/home', '/var/www', '/srv/my files', '/opt'), array()), json_encode(paths('/home, /var/www ,/srv/my files,  /opt')));
check('the slashes a path ends in are not part of it, & the root of the filesystem is still a path', paths('/home/, /var/www///, /, //') === array(TRUE, array('/home', '/var/www', '/'), array()), json_encode(paths('/home/, /var/www///, /, //')));
check('a path written twice is scanned once', paths('/home, /srv, /home/, /home') === array(TRUE, array('/home', '/srv'), array()));
$leftOut = 'An entry of --Scheduled Scan Paths-- was left out, because it is not an absolute path a scan could be given: ';
check('a path that is not absolute is left out, & that is said', paths('home, /srv') === array(TRUE, array('/srv'), array($leftOut.'home')) && paths('./home') === array(TRUE, array(), array($leftOut.'./home')) && paths('~/files') === array(TRUE, array(), array($leftOut.'~/files')), json_encode(paths('home, /srv')));
check('so is one that holds a part that is a dot, two dots or nothing', paths('/srv/../etc, /srv/./a, /srv//a') === array(TRUE, array(), array($leftOut.'/srv/../etc', $leftOut.'/srv/./a', $leftOut.'/srv//a')), json_encode(paths('/srv/../etc, /srv/./a, /srv//a')));
check('so is one that holds a control character, which is shown as it can be, & one PHP would open as a stream', paths("/srv/a\x1b[2Jb, phar:///srv/a.phar") === array(TRUE, array(), array($leftOut.'/srv/a?[2Jb', $leftOut.'phar:///srv/a.phar')), json_encode(paths("/srv/a\x1b[2Jb, phar:///srv/a.phar")));
$sixteen = array(); for ($number = 1; $number <= 16; $number++) $sixteen[] = '/srv/p'.$number;
$tooManyPaths = 'Sixteen paths are read from --Scheduled Scan Paths-- at most, so every one after the sixteenth was left out.';
check('sixteen paths are read', paths(implode(', ', $sixteen)) === array(TRUE, $sixteen, array()));
check('a seventeenth is left out, with every one after it, & that is said once', paths(implode(', ', $sixteen).', /srv/p17, /srv/p18') === array(TRUE, $sixteen, array($tooManyPaths)), json_encode(paths(implode(', ', $sixteen).', /srv/p17, /srv/p18')));
check('an entry that was left out is one of the sixteen, & an empty one is not', paths('home, '.implode(', ', array_slice($sixteen, 0, 15)).', , /srv/p16')[1] === array_slice($sixteen, 0, 15) && count(paths('home, '.implode(', ', array_slice($sixteen, 0, 15)).', , /srv/p16')[2]) === 2);
foreach (array(NULL, array('/home'), 7, TRUE) as $notText) check('a setting that is '.json_encode($notText).' is not text, & names no path', paths($notText) === array(FALSE, array(), array()));
unset($ScheduledScanPaths);
check('neither does a setting config.php does not hold', scheduledScanPaths() === array(FALSE, array(), array()));
$ScheduledScanPaths = '';


// 11. What a run writes down, & reading it back.
$ScanWorkLoc = makeFolder($base.'/Scans', 0700); $ScheduleStateFile = $ScanWorkLoc.'/schedule.state';
$began = time() - 90;
check('a run is written down', saveScheduleRecord($began, 3, 4, 2) === array(TRUE, ''));
$kept = json_decode((string)file_get_contents($ScheduleStateFile), TRUE);
clearstatcache();
check('as six whole numbers, in a file that is root\'s alone', is_array($kept) && array_keys($kept) === array('Record', 'StartedAt', 'EndedAt', 'ExitStatus', 'PathsAsked', 'PathsScanned') && $kept['Record'] === 1 && $kept['StartedAt'] === $began && $kept['EndedAt'] >= $began + 90 && $kept['EndedAt'] <= time() && $kept['ExitStatus'] === 3 && $kept['PathsAsked'] === 4 && $kept['PathsScanned'] === 2 && fileowner($ScheduleStateFile) === 0 && (fileperms($ScheduleStateFile) & 07777) === 0600 && substr((string)file_get_contents($ScheduleStateFile), -1) === PHP_EOL, json_encode($kept));
check('& is read back as it was written', readScheduleRecord() === array(TRUE, $kept), json_encode(readScheduleRecord()));
check('what is handed over as text is written as the number it is', saveScheduleRecord((string)$began, '1', '2', '2') === array(TRUE, '') && readScheduleRecord()[1]['ExitStatus'] === 1 && readScheduleRecord()[1]['StartedAt'] === $began);
// What is not believed.
function kept($changes, $without = '') { global $ScheduleStateFile, $began; $record = array_merge(array('Record' => 1, 'StartedAt' => $began, 'EndedAt' => $began + 60, 'ExitStatus' => 0, 'PathsAsked' => 2, 'PathsScanned' => 2), $changes); if ($without !== '') unset($record[$without]); vanishFile($ScheduleStateFile); writeScratchFile($ScheduleStateFile, json_encode($record).PHP_EOL, 0600); return readScheduleRecord(); }
function vanishFile($path) { clearstatcache(TRUE); if (file_exists($path) or is_link($path)) setAside($path); }
check('a record that could be true is believed', kept(array()) === array(TRUE, array('Record' => 1, 'StartedAt' => $began, 'EndedAt' => $began + 60, 'ExitStatus' => 0, 'PathsAsked' => 2, 'PathsScanned' => 2)) && kept(array('ExitStatus' => 3, 'PathsAsked' => 0, 'PathsScanned' => 0, 'EndedAt' => $began))[0] === TRUE);
$notBelieved = array('a record of another kind' => array('Record' => 2), 'a status a run cannot end with' => array('ExitStatus' => 4), 'a run that began at no time' => array('StartedAt' => 0), 'a run that ended before it began' => array('EndedAt' => $began - 1), 'more paths scanned than were asked for' => array('PathsScanned' => 3), 'a number that is text' => array('ExitStatus' => '0'), 'a number that is not whole' => array('PathsAsked' => 2.5), 'a number below nothing' => array('PathsScanned' => -1), 'something that is no number' => array('EndedAt' => NULL), 'a seventh field' => array('Path' => '/home'));
foreach ($notBelieved as $label => $changes) check($label.' is not believed', kept($changes) === array(FALSE, array()), json_encode(readScheduleRecord()));
foreach (array('Record', 'StartedAt', 'EndedAt', 'ExitStatus', 'PathsAsked', 'PathsScanned') as $field) check('neither is a record without its '.$field, kept(array(), $field) === array(FALSE, array()));
check('nor one with a field it lacks made up for by another', kept(array('Other' => 1), 'Record') === array(FALSE, array()));
vanishFile($ScheduleStateFile);
check('no record is no fault, & is what an installation has before a scan has run on a schedule', readScheduleRecord() === array(FALSE, array()));
foreach (array('not JSON at all' => 'the last run went well', 'a list' => '[1, 2, 3, 4, 5, 6]', 'a number' => '7', 'nothing' => '') as $label => $text) {
  vanishFile($ScheduleStateFile); writeScratchFile($ScheduleStateFile, $text, 0600);
  check('a file that holds '.$label.' is no record', readScheduleRecord() === array(FALSE, array())); }
$wholeRecord = json_encode(array('Record' => 1, 'StartedAt' => $began, 'EndedAt' => $began + 60, 'ExitStatus' => 0, 'PathsAsked' => 2, 'PathsScanned' => 2));
vanishFile($ScheduleStateFile); writeScratchFile($ScheduleStateFile, str_pad($wholeRecord, 4096).'}', 0600);
check('4096 bytes are read & no more, so what follows them is never read', readScheduleRecord()[0] === TRUE && strlen((string)file_get_contents($ScheduleStateFile)) === 4097);
vanishFile($ScheduleStateFile); writeScratchFile($ScheduleStateFile, str_repeat(' ', 4096).$wholeRecord, 0600);
check('& a record that begins beyond them is not read', readScheduleRecord() === array(FALSE, array()));
vanishFile($ScheduleStateFile); writeScratchFile($base.'/elsewhere.state', json_encode(array('Record' => 1, 'StartedAt' => $began, 'EndedAt' => $began + 60, 'ExitStatus' => 0, 'PathsAsked' => 2, 'PathsScanned' => 2)), 0600); symlink($base.'/elsewhere.state', $ScheduleStateFile);
check('a link where the record should be is not followed', readScheduleRecord() === array(FALSE, array()));
// Where it cannot be written.
vanishFile($ScheduleStateFile); chmod($ScanWorkLoc, 0755); clearstatcache();
list ($saved, $notice) = saveScheduleRecord($began, 0, 1, 1);
check('nothing is written into a scan folder another account can open', $saved === FALSE && $notice === $ScanWorkLoc.' can be opened by an account other than root. Run -fp as root.' && !file_exists($ScheduleStateFile), $notice);
chmod($ScanWorkLoc, 0700); clearstatcache(); $RunningAsRoot = FALSE;
list ($saved, $notice) = saveScheduleRecord($began, 0, 1, 1);
check('or by an account that is not root', $saved === FALSE && $notice === 'Only root keeps a folder to itself.' && !file_exists($ScheduleStateFile), $notice);
$RunningAsRoot = TRUE;
$ScanWorkLoc = $base.'/Scans-made'; $ScheduleStateFile = $ScanWorkLoc.'/schedule.state';
check('a scan folder that is not there yet is made, root\'s alone, as a scan makes it', saveScheduleRecord($began, 0, 1, 1) === array(TRUE, '') && is_dir($ScanWorkLoc) && (fileperms($ScanWorkLoc) & 07777) === 0700 && readScheduleRecord()[0] === TRUE);
$ScanWorkLoc = $base.'/Scans'; $ScheduleStateFile = $ScanWorkLoc.'/schedule.state';


// 12. Where the schedule stands, as a part of HRProtect. Until the Engine's applicationTimerState() is defined here, it is an Engine without one.
$PartCategories = array('ScanCore' => 1, 'Scheduled scan' => 1);
function scheduleRow($state, $note) { return array('Part' => 'Scheduled scan', 'Kind' => 'timer', 'Category' => 1, 'State' => $state, 'Version' => '', 'Note' => $note); }
$offNote = 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled.';
$noSystemd = 'systemd is not running on this server, so nothing HRProtect writes runs the schedule.  sudo php protectCore.php --app-scan-scheduled  runs it by hand.';
vanishFile($ScheduleStateFile); $ScheduledScanPaths = '';
check('as HRProtect is shipped the schedule is off, & that is all that is said', scheduleCoverageRow() === scheduleRow('off', $offNote), json_encode(scheduleCoverageRow()));
$ScheduledScanPaths = '/home, /srv';
check('with an Engine that cannot say where a timer stands, a schedule that was asked for is unable', !function_exists('applicationTimerState') && scheduleCoverageRow() === scheduleRow('unable', $noSystemd), json_encode(scheduleCoverageRow()));
// From here the Engine answers what a check set.
$TimerAnswer = array(FALSE, $none); $TimerAsked = array();
eval('function applicationTimerState($timerKey) { global $TimerAnswer, $TimerAsked; $TimerAsked[] = $timerKey; return $TimerAnswer; }');
function timer($asked, $installed, $enabled, $active, $next = '') { global $TimerAnswer; $TimerAnswer = array($asked, array('Installed' => $installed, 'Enabled' => $enabled, 'Active' => $active, 'Next' => $next, 'Last' => '', 'Result' => 'success', 'Status' => '0')); }
$TimerAsked = array(); timer(FALSE, FALSE, FALSE, FALSE);
check('where systemd is not running a schedule that was asked for is unable, & what runs it by hand is said', scheduleCoverageRow() === scheduleRow('unable', $noSystemd) && $TimerAsked === array('scan'), json_encode(scheduleCoverageRow()));
timer(FALSE, TRUE, FALSE, FALSE);
check('though its units are there', scheduleCoverageRow() === scheduleRow('unable', $noSystemd));
timer(TRUE, FALSE, FALSE, FALSE);
check('a timer that is not installed is detached, & what writes it is said', scheduleCoverageRow() === scheduleRow('detached', 'Its timer is not installed.  sudo php protectCore.php --setup --install-service  writes it.'), json_encode(scheduleCoverageRow()));
timer(TRUE, FALSE, TRUE, TRUE);
check('whatever else systemd says of it', scheduleCoverageRow()['State'] === 'detached');
timer(TRUE, TRUE, FALSE, FALSE);
check('one that is written & not enabled is unable, & what enables it is said', scheduleCoverageRow() === scheduleRow('unable', 'Its timer is written & not enabled.  sudo systemctl enable --now hrprotect-scan.timer  enables it.'), json_encode(scheduleCoverageRow()));
timer(TRUE, TRUE, FALSE, TRUE);
check('a timer somebody started by hand, that will not start with the server, is not enabled either', scheduleCoverageRow()['Note'] === 'Its timer is written & not enabled.  sudo systemctl enable --now hrprotect-scan.timer  enables it.');
timer(TRUE, TRUE, TRUE, FALSE);
check('one that is enabled & not running is unable, & what starts it is said', scheduleCoverageRow() === scheduleRow('unable', 'Its timer is enabled & is not running.  sudo systemctl start hrprotect-scan.timer  starts it.'), json_encode(scheduleCoverageRow()));
timer(TRUE, TRUE, TRUE, TRUE, 'Fri 2026-11-20 00:03:12 EST');
check('one that is installed, enabled & running is ready, & says how many paths it scans & when it runs next', scheduleCoverageRow() === scheduleRow('ready', 'It scans 2 path(s). systemd runs it next on Fri 2026-11-20 00:03:12 EST.'), json_encode(scheduleCoverageRow()));
timer(TRUE, TRUE, TRUE, TRUE, '');
check('where systemd names no next run none is said', scheduleCoverageRow() === scheduleRow('ready', 'It scans 2 path(s).'));
foreach (array(1, 'TRUE', NULL) as $notTrue) {
  timer(TRUE, $notTrue, TRUE, TRUE); $installedSays = scheduleCoverageRow()['State'];
  timer(TRUE, TRUE, $notTrue, TRUE); $enabledSays = scheduleCoverageRow()['State'];
  timer(TRUE, TRUE, TRUE, $notTrue); $activeSays = scheduleCoverageRow()['State'];
  check('nothing but TRUE is taken for installed, enabled or running, & '.json_encode($notTrue).' is not', $installedSays === 'detached' && $enabledSays === 'unable' && $activeSays === 'unable'); }
// The switch.
$ScheduledScanPaths = ''; timer(TRUE, TRUE, FALSE, TRUE);
check('with no path set the schedule is off, though its units are written', scheduleCoverageRow() === scheduleRow('off', $offNote));
timer(TRUE, TRUE, TRUE, TRUE, 'Fri 2026-11-20 00:03:12 EST');
check('a timer that is enabled with no path set is unable & not off, because each run scans nothing', scheduleCoverageRow() === scheduleRow('unable', 'Its timer is enabled & --Scheduled Scan Paths-- in config.php is empty, so each run scans nothing.  sudo systemctl disable --now hrprotect-scan.timer  switches it off.'), json_encode(scheduleCoverageRow()));
$ScheduledScanPaths = 'home, ./srv'; timer(TRUE, TRUE, FALSE, FALSE);
check('a setting that names nothing that can be scanned is unable, & says how many entries were left out', scheduleCoverageRow() === scheduleRow('unable', '--Scheduled Scan Paths-- in config.php names nothing that can be scanned. 2 of its entries cannot be scanned & are left out.'), json_encode(scheduleCoverageRow()));
timer(TRUE, TRUE, TRUE, TRUE);
check('whether or not its timer is enabled', scheduleCoverageRow()['Note'] === '--Scheduled Scan Paths-- in config.php names nothing that can be scanned. 2 of its entries cannot be scanned & are left out.');
$ScheduledScanPaths = '/home, srv';
check('one entry that is left out is said of a schedule that is otherwise ready', scheduleCoverageRow() === scheduleRow('ready', 'It scans 1 path(s). 1 of its entries cannot be scanned & is left out.'), json_encode(scheduleCoverageRow()));
$ScheduledScanPaths = array('/home'); timer(TRUE, TRUE, TRUE, TRUE);
check('a setting that is not text is unable, & says what it should be', scheduleCoverageRow() === scheduleRow('unable', '--Scheduled Scan Paths-- in config.php is not text, so nothing can be scanned on a schedule.'), json_encode(scheduleCoverageRow()));
// When it last ran.
$ScheduledScanPaths = '/home, /srv'; timer(TRUE, TRUE, TRUE, TRUE, 'Fri 2026-11-20 00:03:12 EST');
writeScratchFile($ScheduleStateFile, json_encode(array('Record' => 1, 'StartedAt' => $began, 'EndedAt' => $began + 60, 'ExitStatus' => 3, 'PathsAsked' => 2, 'PathsScanned' => 1)).PHP_EOL, 0600);
$lastRan = ' It last ran '.date('F j, Y, g:i a', $began + 60).', scanned 1 of 2 path(s) & ended with status 3.';
check('a schedule that has run says when, how many paths it scanned & the status it ended with', scheduleCoverageRow() === scheduleRow('ready', 'It scans 2 path(s). systemd runs it next on Fri 2026-11-20 00:03:12 EST.'.$lastRan), json_encode(scheduleCoverageRow()));
check('a run that could not scan everything leaves the timer that ran it ready, because where it stands is the timer\'s', scheduleCoverageRow()['State'] === 'ready');
timer(TRUE, FALSE, FALSE, FALSE);
check('it says so whichever way the timer stands', scheduleCoverageRow() === scheduleRow('detached', 'Its timer is not installed.  sudo php protectCore.php --setup --install-service  writes it.'.$lastRan));
$ScheduledScanPaths = '';
check('& where the schedule is off', scheduleCoverageRow() === scheduleRow('off', $offNote.$lastRan));
$ScheduledScanPaths = '/home, srv'; timer(TRUE, TRUE, TRUE, TRUE);
check('what was left out is said before when it last ran', scheduleCoverageRow()['Note'] === 'It scans 1 path(s). 1 of its entries cannot be scanned & is left out.'.$lastRan);
// What is printed is fit to print, & the part is placed.
$ScheduledScanPaths = '/home'; timer(TRUE, TRUE, TRUE, TRUE, "soon\x1b[2J"); vanishFile($ScheduleStateFile);
check('nothing systemd said reaches a terminal as anything but text', scheduleCoverageRow()['Note'] === 'It scans 1 path(s). systemd runs it next on soon?[2J.');
timer(TRUE, TRUE, TRUE, TRUE, str_repeat('n', 1200));
check('& a note is cut where it would be longer than a line should be', strlen(scheduleCoverageRow()['Note']) === 1003 && substr(scheduleCoverageRow()['Note'], -3) === '...');
timer(TRUE, TRUE, TRUE, TRUE);
$PartCategories = array('ScanCore' => 1, 'Scheduled scan' => 3);
check('it is placed under whichever of the four things $PartCategories says', scheduleCoverageRow()['Category'] === 3);
$PartCategories = array('ScanCore' => 1);
check('one that is not placed is of none of them', scheduleCoverageRow()['Category'] === 0);
$PartCategories = 'nothing';
check('& so is every part where nothing is placed', scheduleCoverageRow()['Category'] === 0);
$PartCategories = array('ScanCore' => 1, 'Scheduled scan' => 1);


// 13. --app-scan-scheduled. A scan is a stand-in here, which ends as a check planned.
function run($typed, $plan) {
  global $ScanPlan, $ScanCalls, $ResolveCalls, $EventFacts, $TestLog, $ScanWasToldToStop, $ScanSignalReceived;
  $ScanPlan = $plan; $ScanCalls = $ResolveCalls = $EventFacts = $TestLog = array(); $ScanWasToldToStop = FALSE; $ScanSignalReceived = 0;
  ob_start(); $status = \hooked\runScheduledScanCommand($typed); $printed = (string)ob_get_clean();
  return array($status, $printed); }
function ends($status) { return array($status, FALSE, 0); }
function event($status, $severity, $summary, $asked, $scanned, $found, $unread, $stopped) { return array('Source' => 'schedule', 'Kind' => 'schedule.finished', 'Category' => 1, 'Severity' => $severity, 'Summary' => $summary, 'Detail' => array('ExitStatus' => $status, 'PathsAsked' => $asked, 'PathsScanned' => $scanned, 'PathsWithFindings' => $found, 'PathsNotReadInFull' => $unread, 'Stopped' => $stopped)); }
$Saved = array();
function saving($answer = NULL) { return hooks(array('saveScheduleRecord' => function ($arguments, $count) use ($answer) { global $Saved; $Saved[] = $arguments; return $answer === NULL ? NULL : array('answer', $answer); })); }
$setHint = PHP_EOL.'  sudo php protectCore.php --config    Sets --Scheduled Scan Paths--, where  \'/home, /var/www\'  names two paths.'.PHP_EOL;
vanishFile($ScheduleStateFile); $Scanners = array(TRUE, array('alpha'), ''); $Unusable = array();
// What is typed after it.
$ScheduledScanPaths = '/home'; $Saved = array(); saving();
list ($status, $printed) = run('/srv', array());
check('a value typed after the command is refused, & nothing is scanned, written down or kept', $status === 2 && $printed === PHP_EOL.'--app-scan-scheduled takes no value. It scans what --Scheduled Scan Paths-- in config.php names.'.PHP_EOL.PHP_EOL.'  php protectCore.php --app-scan-scheduled'.PHP_EOL.PHP_EOL && $TestLog === array('WARNING!!! The command --app-scan-scheduled was refused, because it takes no value & one was typed.') && $ScanCalls === array() && $ResolveCalls === array() && $Saved === array() && $EventFacts === array(), $printed);
list ($status, $printed) = run(' ', array(ends(0)));
check('spaces are no value', $status === 0 && count($ScanCalls) === 1);
// A run that scans nothing.
$nothing = 'The scan on a schedule scanned nothing. ';
$ScheduledScanPaths = ''; $Saved = array(); saving(); $before = time();
list ($status, $printed) = run('', array());
$said = $nothing.'No path is set in --Scheduled Scan Paths-- in config.php.';
check('with no path set nothing is scanned, the status is 2, & what sets a path is printed', $status === 2 && $printed === PHP_EOL.$said.PHP_EOL.$setHint.PHP_EOL && $ScanCalls === array() && $ResolveCalls === array(), $printed);
check('that is a warning, because a timer may be running it', $TestLog === array('WARNING!!! '.$said), json_encode($TestLog));
check('it is written down, as a run that was asked for nothing & scanned nothing', count($Saved) === 1 && $Saved[0][0] >= $before && $Saved[0][0] <= time() && array_slice($Saved[0], 1) === array(2, 0, 0) && readScheduleRecord()[0] === TRUE && readScheduleRecord()[1]['ExitStatus'] === 2, json_encode($Saved));
check('& is one event of medium severity, which names no file', $EventFacts === array(event(2, 'medium', $said, 0, 0, 0, 0, FALSE)), json_encode($EventFacts));
$ScheduledScanPaths = array('/home');
list ($status, $printed) = run('', array());
$said = $nothing.'--Scheduled Scan Paths-- in config.php is not text.';
check('a setting that is not text scans nothing either, & what it should be is printed', $status === 2 && $printed === PHP_EOL.$said.PHP_EOL.$setHint.PHP_EOL && $TestLog === array('WARNING!!! '.$said) && $EventFacts === array(event(2, 'medium', $said, 0, 0, 0, 0, FALSE)) && $ResolveCalls === array(), $printed);
$ScheduledScanPaths = 'home, ./srv';
list ($status, $printed) = run('', array());
$said = $nothing.'--Scheduled Scan Paths-- in config.php names nothing that can be scanned.';
check('entries that cannot be scanned are each printed, & each is a warning before the run says it scanned nothing', $status === 2 && $printed === PHP_EOL.$leftOut.'home'.PHP_EOL.PHP_EOL.$leftOut.'./srv'.PHP_EOL.PHP_EOL.$said.PHP_EOL.PHP_EOL && $TestLog === array('WARNING!!! The scan on a schedule was not given every path it was asked for. '.$leftOut.'home', 'WARNING!!! The scan on a schedule was not given every path it was asked for. '.$leftOut.'./srv', 'WARNING!!! '.$said), $printed.json_encode($TestLog));
check('they are counted as asked for & not scanned, & no scanner is chosen for nothing', $EventFacts === array(event(2, 'medium', $said, 2, 0, 0, 0, FALSE)) && $ResolveCalls === array() && array_slice($Saved[count($Saved) - 1], 1) === array(2, 2, 0), json_encode($EventFacts));
$ScheduledScanPaths = '/home, /srv'; $Scanners = array(FALSE, array(), 'The scanner alpha is not installed.');
list ($status, $printed) = run('', array());
$said = $nothing.'No scanner could be chosen. The scanner alpha is not installed.';
check('where no scanner can be chosen nothing is scanned, & the reason is the one a scan gives', $status === 2 && $printed === PHP_EOL.$said.PHP_EOL.PHP_EOL && $TestLog === array('WARNING!!! '.$said) && $ResolveCalls === array(array('scanners', '')) && $ScanCalls === array() && $EventFacts === array(event(2, 'medium', $said, 2, 0, 0, 0, FALSE)), $printed);
$Scanners = array(TRUE, array('alpha', 'beta'), '');
// A run that scans.
function ran($scanned, $asked, $status, $more = '') { return 'The scan on a schedule scanned '.$scanned.' of '.$asked.' path(s) & ended with status '.$status.'.'.$more; }
$Saved = array(); saving();
list ($status, $printed) = run('', array(ends(0), ends(0)));
check('each path is scanned in turn, in the foreground, with the scanners a scan that names none runs', $status === 0 && $ScanCalls === array(array('/home', array('alpha', 'beta'), ''), array('/srv', array('alpha', 'beta'), '')) && $ResolveCalls === array(array('scanners', ''), array('target', '/home'), array('target', '/srv')), json_encode($ResolveCalls));
check('what it is about to do & how it went are printed around the scans', $printed === PHP_EOL.'Scanning 2 path(s) on the schedule.'.PHP_EOL.PHP_EOL.ran(2, 2, 0).PHP_EOL.PHP_EOL, $printed);
check('a run that found nothing only narrates, is of info severity & is written down', $TestLog === array('Op-Act: '.ran(2, 2, 0)) && $EventFacts === array(event(0, 'info', ran(2, 2, 0), 2, 2, 0, 0, FALSE)) && array_slice($Saved[0], 1) === array(0, 2, 2), json_encode($TestLog));
list ($status, $printed) = run('', array(ends(0), ends(1)));
check('a run that found something exits 1, which is of low severity & no warning', $status === 1 && $TestLog === array('Op-Act: '.ran(2, 2, 1)) && $EventFacts === array(event(1, 'low', ran(2, 2, 1), 2, 2, 1, 0, FALSE)), json_encode($EventFacts));
list ($status, $printed) = run('', array(ends(3), ends(1)));
check('a threat outranks a path that was not read in full', $status === 1 && $EventFacts === array(event(1, 'low', ran(2, 2, 1), 2, 2, 1, 1, FALSE)), json_encode($EventFacts));
list ($status, $printed) = run('', array(ends(0), ends(3)));
check('a path that was not read in full leaves the run at 3, which is a warning & of medium severity', $status === 3 && $TestLog === array('WARNING!!! '.ran(2, 2, 3)) && $EventFacts === array(event(3, 'medium', ran(2, 2, 3), 2, 2, 0, 1, FALSE)), json_encode($TestLog));
list ($status, $printed) = run('', array(ends(2), ends(0)));
check('a path whose scan could not start is not scanned, & the run cannot call everything clean', $status === 3 && count($ScanCalls) === 2 && $TestLog === array('WARNING!!! '.ran(1, 2, 3)) && $EventFacts === array(event(3, 'medium', ran(1, 2, 3), 2, 1, 0, 0, FALSE)), json_encode($EventFacts));
list ($status, $printed) = run('', array(ends(2), ends(1)));
check('a threat in the path that was scanned still outranks it', $status === 1 && $EventFacts === array(event(1, 'low', ran(1, 2, 1), 2, 1, 1, 0, FALSE)));
list ($status, $printed) = run('', array(ends(2), ends(2)));
check('where no scan could start the run scanned nothing & exits 2, as where another scan held the lock throughout', $status === 2 && $TestLog === array('WARNING!!! '.ran(0, 2, 2)) && $EventFacts === array(event(2, 'medium', ran(0, 2, 2), 2, 0, 0, 0, FALSE)) && $printed === PHP_EOL.'Scanning 2 path(s) on the schedule.'.PHP_EOL.PHP_EOL.ran(0, 2, 2).PHP_EOL.PHP_EOL, $printed);
foreach (array(4, 255, -1, '0', NULL, TRUE) as $notStatus) {
  list ($status, $printed) = run('', array(ends($notStatus), ends(0)));
  check('a scan that answers '.json_encode($notStatus).' has not said it scanned anything', $status === 3 && $EventFacts[0]['Detail']['PathsScanned'] === 1); }
// A path that cannot be scanned.
$Unusable = array('/home');
list ($status, $printed) = run('', array(ends(0)));
check('a path that cannot be scanned is passed over with what a scan would say of it, & the run goes on', $status === 3 && $ScanCalls === array(array('/srv', array('alpha', 'beta'), '')) && $printed === PHP_EOL.'Scanning 2 path(s) on the schedule.'.PHP_EOL.PHP_EOL.'/home does not exist.'.PHP_EOL.PHP_EOL.ran(1, 2, 3).PHP_EOL.PHP_EOL && $TestLog === array('WARNING!!! The scan on a schedule passed over /home. /home does not exist.', 'WARNING!!! '.ran(1, 2, 3)), $printed.json_encode($TestLog));
$Unusable = array('/home', '/srv');
list ($status, $printed) = run('', array());
check('where every path is passed over nothing was scanned', $status === 2 && $ScanCalls === array() && $EventFacts === array(event(2, 'medium', ran(0, 2, 2), 2, 0, 0, 0, FALSE)));
$Unusable = array(); $ScheduledScanPaths = 'home, /srv';
list ($status, $printed) = run('', array(ends(0)));
check('an entry that was left out is a path that was asked for & not scanned, so a path that was mistyped is never called clean', $status === 3 && $ScanCalls === array(array('/srv', array('alpha', 'beta'), '')) && $EventFacts === array(event(3, 'medium', ran(1, 2, 3), 2, 1, 0, 0, FALSE)) && $TestLog === array('WARNING!!! The scan on a schedule was not given every path it was asked for. '.$leftOut.'home', 'WARNING!!! '.ran(1, 2, 3)), json_encode($TestLog));
// A scan that was stopped ends the run.
$ScheduledScanPaths = '/home, /srv, /opt'; $stopped = ' A scan of it was stopped, & the run ended there.';
list ($status, $printed) = run('', array(array(3, TRUE, 0), ends(0), ends(0)));
check('a scan that was told to stop ends the run, & no later path is scanned', $status === 3 && $ScanCalls === array(array('/home', array('alpha', 'beta'), '')) && $EventFacts === array(event(3, 'medium', ran(1, 3, 3, $stopped), 3, 1, 0, 1, TRUE)) && $TestLog === array('WARNING!!! '.ran(1, 3, 3, $stopped)) && $printed === PHP_EOL.'Scanning 3 path(s) on the schedule.'.PHP_EOL.PHP_EOL.ran(1, 3, 3, $stopped).PHP_EOL.PHP_EOL, $printed.json_encode($TestLog));
list ($status, $printed) = run('', array(ends(0), array(0, FALSE, 15), ends(0)));
check('so does one that was sent a signal after it last asked, which the next scan would have forgotten', $status === 3 && count($ScanCalls) === 2 && $EventFacts === array(event(3, 'medium', ran(2, 3, 3, $stopped), 3, 2, 0, 0, TRUE)), json_encode($EventFacts));
list ($status, $printed) = run('', array(ends(0), ends(0), array(3, TRUE, 15)));
check('a run whose last scan was stopped says so as well', $status === 3 && count($ScanCalls) === 3 && $EventFacts[0]['Detail']['Stopped'] === TRUE && $EventFacts[0]['Summary'] === ran(3, 3, 3, $stopped));
list ($status, $printed) = run('', array(array(1, TRUE, 0), ends(0), ends(0)));
check('what a stopped scan had found is still what the run found', $status === 1 && count($ScanCalls) === 1 && $EventFacts === array(event(1, 'low', ran(1, 3, 1, $stopped), 3, 1, 1, 0, TRUE)) && $TestLog === array('Op-Act: '.ran(1, 3, 1, $stopped)), json_encode($TestLog));
foreach (array(array(1, 0), array('TRUE', 0), array(FALSE, '0'), array(NULL, NULL)) as $notStopped) {
  list ($status, $printed) = run('', array(array(0, $notStopped[0], $notStopped[1]), ends(0), ends(0)));
  check('a scan that left '.json_encode($notStopped).' behind was not stopped, & the run goes on', $status === 0 && count($ScanCalls) === 3); }
list ($status, $printed) = run('', array(ends(3), ends(0), ends(0)));
check('a scan that stopped itself, as one does at --Maximum Scan Findings--, does not end the run', $status === 3 && count($ScanCalls) === 3 && $EventFacts[0]['Detail']['Stopped'] === FALSE);
// Writing it down, & keeping the event, change nothing a run does.
$ScheduledScanPaths = '/home'; $Saved = array(); saving(array(FALSE, 'The disk is full.'));
list ($status, $printed) = run('', array(ends(0)));
check('a run that could not be written down says so in a warning, & exits as it would have', $status === 0 && $TestLog === array('Op-Act: '.ran(1, 1, 0), 'WARNING!!! How the scan on a schedule went could not be written down, so --app-coverage will not say when it last ran. The disk is full.') && count($EventFacts) === 1, json_encode($TestLog));
hooks(); vanishFile($ScheduleStateFile);
list ($status, $printed) = run('', array(ends(1)));
check('with nothing stood in for, what a run writes down is what --app-coverage reads', $status === 1 && readScheduleRecord()[0] === TRUE && readScheduleRecord()[1]['ExitStatus'] === 1 && readScheduleRecord()[1]['PathsAsked'] === 1 && readScheduleRecord()[1]['PathsScanned'] === 1);
timer(TRUE, TRUE, TRUE, TRUE);
check('& the row of the schedule then says when it last ran', strpos(scheduleCoverageRow()['Note'], ', scanned 1 of 1 path(s) & ended with status 1.') !== FALSE);

// 14. The checks of the scan on a schedule that changing each line of its functions, by rule, showed to be missing. Documentation/Build/Tests/hrprotect-mutate.py made the changes,
// & each survived until its check was here. The checks this section held of the Engine's own functions are the Engine's now, in its test_schedule-cli.php.
check('an entry of 1500 characters that is left out of the paths is said with its first 1000', paths(str_repeat('r', 1500)) === array(TRUE, array(), array($leftOut.str_repeat('r', 1000).'...')));
// A notice of an entry is longer than 1000 bytes where its entry was cut to 1000. It is printed as it is logged, with that one cut.
$longNotice = $leftOut.str_repeat('r', 1000).'...';
$ScheduledScanPaths = str_repeat('r', 1500).', /srv'; $Unusable = array(); $Scanners = array(TRUE, array('alpha'), ''); saving();
list ($status, $printed) = run('', array(ends(0)));
check('a notice of an entry is printed whole, with the cut its entry was given & no other', $status === 3 && strlen($longNotice) > 1000 && strpos($printed, PHP_EOL.$longNotice.PHP_EOL.PHP_EOL.'Scanning 1 path(s) on the schedule.'.PHP_EOL) === 0 && $TestLog[0] === 'WARNING!!! The scan on a schedule was not given every path it was asked for. '.$longNotice, $printed);
$longPath = '/'.str_repeat('p', 1500); $ScheduledScanPaths = $longPath.', /srv'; $Unusable = array($longPath);
list ($status, $printed) = run('', array(ends(0)));
check('a path of 1500 characters that is passed over is logged with its first 1000', $status === 3 && $ScanCalls === array(array('/srv', array('alpha'), '')) && $TestLog[0] === 'WARNING!!! The scan on a schedule passed over /'.str_repeat('p', 999).'.... '.$longPath.' does not exist.', json_encode($TestLog));
$Unusable = array(); $ScheduledScanPaths = '/home'; hooks();

finish('test_hrprotect_schedule');
