<?php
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
// / HRProtect Protect Core.
// / This file contains the core logic of the application.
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
// / A function to verify that this installation is complete, current & usable.
// / Returns a verification boolean, the path of the config file, the version reported by
// / versionInfo.php & the core loaded flag, in that order.
// / The pins below are this application's, & they are all it supplies.
// / Everything else is the kernel's verifyInstallationState, which every application built on the Engine boots through.
// / It finds who runs this process, reads versionInfo.php & config.php, checks both against these pins, derives every location & reads the install secret.
// / Every failure other than the secret is fatal & halts there, because nothing downstream
// / can operate without a config file or against a mismatched core.
function verifyInstallation() {
  // / Set variables.
  global $HRProtectVersion, $EngineApplicationVersion, $RequiredConfigVersion, $RequiredSetupCoreVersion, $RequiredDependencyCoreVersion, $RequiredDependsVersion, $RequiredPipelineCoreVersion, $RequiredWorkflowCoreVersion, $RequiredAuthenticationCoreVersion, $RequiredEmailCoreVersion, $RequiredEventCoreVersion, $RequiredEngineVersion, $RequiredSecretVersion, $CoreLoaded, $Version, $EnableMemoryProtection;
  $InstallationIsVerified = FALSE;
  $configFile = '';
  $CoreLoaded = TRUE;
  // / Define what version of HRProtect this core file represents.
  // / Note that this number does not have to match the version numbers of the Engine's components listed below.
  $HRProtectVersion = 'v0.0.8';
  $HRProtectVersion = ltrim($HRProtectVersion, 'vV');
  // / Handed to the Engine here, where it is defined, so there is only ever one copy.
  $EngineApplicationVersion = $HRProtectVersion;
  // / Define the minimum acceptable config.php version that this protectCore.php can accept.
  // / This is only raised when a release adds or removes a config setting, in either half of the configuration template.
  // / A release that changes no settings leaves this alone, so existing config files keep working.
  // / Any config.php version that is greater (newer) than the version listed below is considered acceptable.
  $RequiredConfigVersion = 'v0.0.8';
  $RequiredConfigVersion = ltrim($RequiredConfigVersion, 'vV');
  // / No Core Manager version is pinned here. Every manager role is a subcomponent of the
  // / Engine & getAcceptedManagers() inside the Engine pins each one exactly.
  // / The Setup Core component version this core requires.
  // / This is an exact match. A component built for another core may not be called safely.
  $RequiredSetupCoreVersion = 'v4.2.5';
  $RequiredSetupCoreVersion = ltrim($RequiredSetupCoreVersion, 'vV');
  // / The Dependency Core component version this core requires.
  // / This is an exact match. A component built for another core may not be called safely.
  $RequiredDependencyCoreVersion = 'v4.2.4';
  $RequiredDependencyCoreVersion = ltrim($RequiredDependencyCoreVersion, 'vV');
  // / The dependency manifest version this core requires, which is its own half's.
  // / Raise this whenever a dependency is added, removed, or its minimum version moves.
  // / The Engine pins its own half itself.
  $RequiredDependsVersion = 'v0.0.1';
  $RequiredDependsVersion = ltrim($RequiredDependsVersion, 'vV');
  // / The Pipeline Core component version this core requires.
  // / This is an exact match, because a component built for another core may dispatch a scanner with arguments that have moved.
  // / The pipelines this application accepts are listed in its contract, in app-engine-config.php, so adding a pipeline or moving one to a new version raises nothing here.
  $RequiredPipelineCoreVersion = 'v4.2.4';
  $RequiredPipelineCoreVersion = ltrim($RequiredPipelineCoreVersion, 'vV');
  // / The Workflow Core, Authentication Core & Email Core component versions this core requires.
  // / Each is an exact match, for the reason every Engine core's is.
  // / This application offers no workflows & no accounts, & each is pinned all the same, because each ships with the Engine & -v reports each.
  $RequiredWorkflowCoreVersion = 'v4.2.5';
  $RequiredWorkflowCoreVersion = ltrim($RequiredWorkflowCoreVersion, 'vV');
  $RequiredAuthenticationCoreVersion = 'v4.2.3';
  $RequiredAuthenticationCoreVersion = ltrim($RequiredAuthenticationCoreVersion, 'vV');
  $RequiredEmailCoreVersion = 'v4.2.0';
  $RequiredEmailCoreVersion = ltrim($RequiredEmailCoreVersion, 'vV');
  // / The Event Core component version this core requires. It is a core of this application's own, in Resources/Cores.
  // / This is an exact match, for the reason every component's is. It is loaded when the first event is to be kept or read, & not before.
  // / One that is missing or mismatched is treated as absent. Nothing is recorded, & nothing else changes. See Documentation/ABOUT_EVENTS.txt.
  $RequiredEventCoreVersion = 'v0.0.3';
  $RequiredEventCoreVersion = ltrim($RequiredEventCoreVersion, 'vV');
  // / The Engine version this application requires.
  // / This is an exact match & it is free, because the Engine is bundled with this release
  // / rather than installed beside it.
  // / --build cannot write this pin, because it runs inside the Engine. Move it by hand.
  $RequiredEngineVersion = 'v4.2.5';
  $RequiredEngineVersion = ltrim($RequiredEngineVersion, 'vV');
  // / No bootstrap script is pinned, because this application ships none.
  // / The Engine therefore accepts none, & -fp disables one that is put in Documentation/Build.
  // / The secret file version this core requires.
  // / This is an exact match. A secret file reporting anything else is deleted & rewritten.
  // / Raise this to force every installation in the wild off an exposed or outdated secret.
  $RequiredSecretVersion = 'v0.0.1';
  $RequiredSecretVersion = ltrim($RequiredSecretVersion, 'vV');
  // / The kernel verifies the installation against the pins above.
  list ($InstallationIsVerified, $configFile) = verifyInstallationState(__FILE__, $HRProtectVersion, $RequiredConfigVersion);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $configFile is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return array($InstallationIsVerified, $configFile, $Version, $CoreLoaded); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify that every input a request carries is properly sanitized.
// / Accepts nothing. Returns a validity boolean & the two session tokens, in that order.
// / A session's tokens are the only input this release reads from a request, & the kernel derives a session's identity from them.
// / A command line carries no token, so both are empty there & the kernel makes a pair.
// / What a command line argument holds is read by the function that handles the command, because only it knows whether a value is a name or a path.
function verifyInputs() {
  // / Set variables.
  global $EnableMemoryProtection;
  $InputsAreVerified = TRUE;
  $Token1 = $Token2 = '';
  $variableIsSanitized = array();
  $var = FALSE;
  $key = 0;
  if (isset($_POST['Token1'])) list ($Token1, $variableIsSanitized[$key++]) = sanitize($_POST['Token1'], TRUE);
  if (isset($_POST['Token2'])) list ($Token2, $variableIsSanitized[$key++]) = sanitize($_POST['Token2'], TRUE);
  // / Check the list of error check results and see if any errors occurred.
  foreach ($variableIsSanitized as $var) if (!$var) ($InputsAreVerified = FALSE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $variableIsSanitized, $key, $var);
  return array($InputsAreVerified, $Token1, $Token2); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to set this application's own global variables for the session.
// / Accepts nothing. Returns a validity boolean, which is TRUE once every one has been set.
// / The Engine's are set before this runs, by the Engine's startEngine(), & the data locations by the kernel.
// / What is left is HRProtect's own.
// /   $QuarantineLoc      Quarantine in the data location, where a quarantined file is kept with its record.
// /   $ReportLoc          Reports in the data location, where each scan writes what it found.
// /   $ScanWorkLoc        Scans in the data location, where a scan works while it runs.
// /   $ScanStageDir       The folder one scan reads files into. It is empty until a scan makes one.
// /   $ScanScratchDir     The folder one scan's scanners write into. It is empty until a scan makes one, & a scanner pipeline reads it through the contract's map.
// /   $ScanStateFile      Where the scan that is running writes down how far it is.
// /   $ScanStopFile       Where a scan is asked to stop.
// /   $EventLoc           Events in the data location, where the Event Core keeps the record of what was done & found.
// /   $EventCoreState     What this command has learned about the Event Core: ready, off, detached, refused or unable. Empty until it has asked.
// /   $EventCoreNotice    What an administrator should be told about the Event Core where it is not ready.
// /   $EventRecordFailed  Whether this command has said that an event could not be written, which it says once.
// /   $ScanStartWait      How many seconds a command waits for a worker to say that its scan began.
// /   $ScanStopWait       How many seconds a command waits for a scan it asked to stop to say that it ended.
// /   $FileActions        What a scan may do with a file that is not clean.
// /   $KernelFilesystems  The kinds of filesystem no scan reads, because the kernel fills them rather than a disk.
// / Each location hangs off the data root the kernel derived, so nothing here can fail, & the check is reaching the end.
// / The four locations are declared in the contract's $EngineManagedLocations, so -fp makes each & gives it the root-only role.
function verifyGlobals() {
  // / Set variables.
  global $DataRootLoc, $DirSep, $QuarantineLoc, $ReportLoc, $ScanWorkLoc, $ScanStageDir, $ScanScratchDir, $ScanStateFile, $ScanStopFile, $ScheduleStateFile, $CoverageStateFile, $ScanStartWait, $ScanStopWait, $ScanBreakerLimit, $FileActions, $KernelFilesystems, $ProtectionCategories, $PartCategories, $EventLoc, $EventCoreState, $EventCoreNotice, $EventRecordFailed, $EnableMemoryProtection;
  $GlobalsAreVerified = FALSE;
  $QuarantineLoc = $DataRootLoc.$DirSep.'Quarantine';
  $ReportLoc = $DataRootLoc.$DirSep.'Reports';
  $ScanWorkLoc = $DataRootLoc.$DirSep.'Scans';
  $ScanStageDir = $ScanScratchDir = '';
  // / What the scan that is running has done so far, & a request for it to stop. Each is one file in the scan folder, which only root can open.
  $ScanStateFile = $ScanWorkLoc.$DirSep.'scan.state';
  $ScanStopFile = $ScanWorkLoc.$DirSep.'scan.stop';
  // / How the last scan on a schedule went, from v0.0.7. It is one more file in the scan folder, & --app-coverage reads it.
  $ScheduleStateFile = $ScanWorkLoc.$DirSep.'schedule.state';
  // / What the last check of coverage on a schedule saw, from v0.0.8. It is one more file in the scan folder, & the next check compares what it sees with it.
  $CoverageStateFile = $ScanWorkLoc.$DirSep.'coverage.state';
  // / Where the event record is kept, & what this command has learned about the core that keeps it. Nothing is asked until a command has an event to keep or to read.
  $EventLoc = $DataRootLoc.$DirSep.'Events';
  $EventCoreState = $EventCoreNotice = '';
  $EventRecordFailed = FALSE;
  // / A worker loads the whole application before it says anything, which takes a small server some seconds. A scanner that is running is not interrupted, so a scan may take as long to stop.
  $ScanStartWait = 30;
  $ScanStopWait = 30;
  // / How many single files in a row a scanner may leave unfinished before a scan hands it a file of this application's own, to learn whether it is working.
  $ScanBreakerLimit = 3;
  // / The four things this application protects or serves, by number, & which of them each of its parts works for. --app-coverage lists the parts under them.
  // / A part is named as the contract names its pipeline, or as this application names a Core or a schedule of its own. One that is not placed here is listed last.
  $ProtectionCategories = array(1 => 'This machine', 2 => 'This server', 3 => 'This network', 4 => 'The blue team');
  $PartCategories = array('ScanCore' => 1, 'ClamAV' => 1, 'Quarantine' => 1, 'Event Core' => 4, 'Scheduled scan' => 1, 'Scheduled check' => 4);
  $FileActions = array('quarantine', 'report');
  $KernelFilesystems = array('proc', 'sysfs', 'devtmpfs', 'devpts', 'cgroup', 'cgroup2', 'securityfs', 'debugfs', 'tracefs', 'pstore', 'bpf', 'configfs', 'fusectl', 'hugetlbfs', 'mqueue', 'binfmt_misc', 'autofs', 'efivarfs', 'nsfs', 'rpc_pipefs', 'selinuxfs');
  $GlobalsAreVerified = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection);
  return array($GlobalsAreVerified); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to declare every sandbox profile this application uses.
// / Accepts nothing. Returns an array of profile name to a record describing it.
// /
// / This is code rather than configuration & it is never shown to an administrator.
// / The Engine asks for this array as it starts, through $EngineSandboxProvider in the contract,
// / & assembles the sandbox from it. It knows nothing about ClamAV or ScanCore & it does
// / not need to, because a profile is data.
// /
// / Every field is optional except OperationType. A profile that needs nothing declares nothing.
// /   OperationType   What the per operation resource limit is looked up under.
// /   ReadOnlyPaths   Bound read only if present. A missing path is skipped rather than
// /                   refused, because a tool may be installed without its data.
// /   Reason          Why this profile is not empty. Read this before changing anything.
// /
// / Every scanner is of the Scan type, so one ceiling in --Maximum Per Conversion Resources-- covers both.
function getSandboxProfiles() {
  // / Set variables.
  global $EnableMemoryProtection;
  $SandboxProfiles = array();
  $SandboxProfiles = array(

    // / clamscan cannot start without its signature database, & ClamAV 1.5 & later also refuses without the certificates it verifies that database against.
    // / Both are read only, & both are where every Debian & Ubuntu package puts them.
    'clamav' => array(
      'OperationType' => 'Scan',
      'ReadOnlyPaths' => array('/var/lib/clamav', '/etc/clamav'),
      'Reason' => 'The signature database & the certificates that verify it are read from these directories.'),

    // / ScanCore ships inside this application, so its directory is handed to the sandbox by
    // / the pipeline as a read only resource rather than named here.
    // / ScanCore is a PHP program, & PHP loads its extensions from the files under /etc/php.
    // / Without them ctype is missing & ScanCore stops as it loads its classifiers.
    'scancore' => array(
      'OperationType' => 'Scan',
      'ReadOnlyPaths' => array('/etc/php'),
      'Reason' => 'PHP reads the configuration that loads its extensions from this directory.'),

    // / A profile that declares only its operation type is not an oversight.
    'generic' => array('OperationType' => 'Generic'));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SandboxProfiles is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $SandboxProfiles; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hold the configuration utility's understanding of HRProtect's half of config.php.
// / Accepts no arguments.
// / Returns a multidimensional array of sections, each holding its variables.
// / The Engine reads it because the contract names it in $EngineConfigModelProvider, & joins it to engineConfigModel(),
// / which models the Engine's half. Every setting the kernel or the Engine reads is modelled there.
// /
// / This array changes when HRProtect's half of the template, Resources/Contract/config-template.php, changes.
// / Update it whenever $ConfigVersion is raised, & without fail whenever $RequiredConfigVersion is raised.
// / A variable it does not know is reported as unaccounted & can still be edited by hand, but cannot be reset or repaired.
// /
// / The section names must match config.php exactly, including any typo.
// / Security Informations is spelled that way in the Engine's half & here, & correcting it here alone would orphan every setting in that section.
// / A section the Engine's half shares is one section, & the Engine's settings come first in it.
// /
// / Every default is read from the template, so a reset restores exactly what a fresh installation would have had.
// /
// / Each variable carries the following.
// /   Type          bool, int, string, array, path, expression or version.
// /   Depends       Another variable this one is meaningless without. Empty when free standing.
// /   Description   The label config.php gives it. The comment block is shown alongside.
function applicationConfigModel() {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfigModel = array();
  $ConfigModel = array(
    // / $ConfigVersion is declared above the first section header, so it belongs to no
    // / section. It is modelled here as read only, so no reset & no edit touches it.
    'Unsectioned' => array('Writable' => FALSE, 'Variables' => array(
      'ConfigVersion' => array('Type' => 'version', 'Depends' => '', 'Description' => 'Config Version. Read only. Raised by an update & by a repair.'))),
    'Security Informations' => array('Writable' => TRUE, 'Variables' => array(
      'InfectedFileAction' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Infected File Action'),
      'SuspiciousFileAction' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Suspicious File Action'),
      'MaxScanFindings' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Maximum Scan Findings'),
      'ScanBatchFiles' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Scan Batch Files'),
      'ScanBatchSize' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Scan Batch Size'),
      'ScanCoreMemoryLimit' => array('Type' => 'int', 'Depends' => '', 'Description' => 'ScanCore Memory Limit'),
      'ScanCoreChunkSize' => array('Type' => 'int', 'Depends' => '', 'Description' => 'ScanCore Chunk Size'),
      'ScanCoreDebug' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'ScanCore Debug Mode'),
      'ScanCoreVerbose' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'ScanCore Enhanced Verbosity'),
      'ScheduledScanPaths' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Scheduled Scan Paths'),
      'ScheduledScanCalendar' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Scheduled Scan Calendar'),
      'ScheduledCoverageCalendar' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Scheduled Coverage Calendar'))),
    'General Information' => array('Writable' => TRUE, 'Variables' => array(
      'WriteScanReports' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Write Scan Reports'),
      'RecordEvents' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Record Events'))));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $ConfigModel; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the Engine's version report what only HRProtect knows.
// / Accepts nothing. Returns the rows & sections the report places among its own, keyed by where each goes.
// / The Engine prints -v & names this in $EngineReportProvider, so this application writes no report of its own.
// / A row is a Label, a Text & whether it Failed, & a failed row is counted with the report's own.
// / It adds one section, Protection, which says what a scan would run & do, where the Event Core stands, where the scan on a schedule stands,
// / where the check of coverage on a schedule stands, from v0.0.8, & whether the three folders it keeps are root's alone.
// / The Event Core is asked where it stands & is not loaded, so -v changes nothing & answers any account.
// / The scan on a schedule is asked as --app-coverage asks, from v0.0.7, which runs nothing but what the Engine asks of systemd & changes nothing.
// / Only root can read when it last ran, so any other account is told where its timer stands & no more.
// / The check of coverage on a schedule is asked the same way, from v0.0.8. Its timer is its switch & no setting is,
// / so it is not listed with what config.php switches off, & its row says what switches it on.
// / A folder that is not there yet is not a failure, because -fp or the first scan makes it. One another account can open is.
// / -v answers any account, & only root can count what a folder holds, so every other account is told only that it is closed to it.
function applicationVersionReport() {
  // / Set variables.
  global $DefaultVirusScanner, $InfectedFileAction, $SuspiciousFileAction, $FileActions, $QuarantineLoc, $ReportLoc, $EventLoc, $RunningAsRoot, $EnableMemoryProtection;
  $ReportSections = array('Dependencies' => array(), 'DependencyNotes' => array(), 'SectionsAfterDependencies' => array(), 'SwitchedOff' => array(), 'SectionsAfterSwitchedOff' => array(), 'SectionsAfterResources' => array());
  $protectionRows = $folderStatus = $folderEntries = $actionSettings = $scheduleRow = $checkRow = array();
  $scannerName = $folderLabel = $folderPath = $folderText = $actionLabel = $actionValue = $eventCoreState = $eventCoreVersion = $eventCoreNotice = '';
  $folderPatterns = array('Quarantine' => '/\.quarantined$/D', 'Reports' => '/^Scan-.*\.json$/D', 'Events' => '/^Events-[0-9]{8}\.jsonl$/D');
  $scannerIsUsable = $folderFailed = FALSE;
  $scannerName = strtolower(trim((string)$DefaultVirusScanner));
  $scannerIsUsable = ($scannerName === 'all' or (function_exists('scannerIsInstalled') && scannerIsInstalled($scannerName)));
  $protectionRows[] = array('Label' => 'Default scanner', 'Text' => ($scannerIsUsable ? 'OK, '.$scannerName : 'NOT INSTALLED, '.$scannerName.'. Run --setup --check-depends, or change --Default Virus Scanner--'), 'Failed' => !$scannerIsUsable);
  $actionSettings = array('Infected files' => $InfectedFileAction, 'Suspicious files' => $SuspiciousFileAction);
  foreach ($actionSettings as $actionLabel => $actionValue) {
    if (!in_array(strtolower(trim((string)$actionValue)), (array)$FileActions, TRUE)) $protectionRows[] = array('Label' => $actionLabel, 'Text' => 'NOT VALID in config.php, so each is reported & left where it is', 'Failed' => TRUE);
    else $protectionRows[] = array('Label' => $actionLabel, 'Text' => (strtolower(trim((string)$actionValue)) === 'quarantine' ? 'QUARANTINED' : 'REPORTED & left where they are'), 'Failed' => FALSE); }
  list ($eventCoreState, $eventCoreVersion, $eventCoreNotice) = eventCoreStanding();
  if ($eventCoreState === 'ready') $protectionRows[] = array('Label' => 'Event Core', 'Text' => 'OK, '.$eventCoreVersion, 'Failed' => FALSE);
  else if ($eventCoreState === 'off') {
    $protectionRows[] = array('Label' => 'Event Core', 'Text' => 'SWITCHED OFF, so nothing is recorded', 'Failed' => FALSE);
    $ReportSections['SwitchedOff'][] = array('Event record', 'Record Events'); }
  else $protectionRows[] = array('Label' => 'Event Core', 'Text' => ($eventCoreState === 'detached' ? 'NOT INSTALLED' : 'REFUSED').', so nothing is recorded. '.$eventCoreNotice, 'Failed' => TRUE);
  $scheduleRow = scheduleCoverageRow();
  if ($scheduleRow['State'] === 'off') {
    $protectionRows[] = array('Label' => 'Scheduled scan', 'Text' => 'SWITCHED OFF, so nothing is scanned on a schedule', 'Failed' => FALSE);
    $ReportSections['SwitchedOff'][] = array('Scan on a schedule', 'Scheduled Scan Paths'); }
  else $protectionRows[] = array('Label' => 'Scheduled scan', 'Text' => ($scheduleRow['State'] === 'ready' ? 'OK. ' : 'NOT WATCHING, '.$scheduleRow['State'].'. ').$scheduleRow['Note'], 'Failed' => ($scheduleRow['State'] !== 'ready'));
  $checkRow = checkCoverageRow();
  if ($checkRow['State'] === 'off') $protectionRows[] = array('Label' => 'Scheduled check', 'Text' => 'SWITCHED OFF. '.$checkRow['Note'], 'Failed' => FALSE);
  else $protectionRows[] = array('Label' => 'Scheduled check', 'Text' => ($checkRow['State'] === 'ready' ? 'OK. ' : 'NOT WATCHING, '.$checkRow['State'].'. ').$checkRow['Note'], 'Failed' => ($checkRow['State'] !== 'ready'));
  foreach (array('Quarantine' => $QuarantineLoc, 'Reports' => $ReportLoc, 'Events' => $EventLoc) as $folderLabel => $folderPath) {
    clearstatcache(TRUE, (string)$folderPath);
    $folderStatus = @lstat((string)$folderPath);
    $folderFailed = FALSE;
    if (!is_array($folderStatus)) $folderText = 'NOT PRESENT, -fp or the first scan creates it';
    else if (((int)$folderStatus['mode'] & 0170000) !== 0040000 or (int)$folderStatus['uid'] !== 0 or ((int)$folderStatus['mode'] & 0077) !== 0) {
      $folderText = 'OPEN TO ANOTHER ACCOUNT at '.$folderPath.', run -fp as root';
      $folderFailed = TRUE; }
    else if (!$RunningAsRoot) $folderText = 'OK, closed to every account but root';
    else {
      $folderEntries = (array)@scandir((string)$folderPath);
      $folderText = 'OK, holds '.count(preg_grep($folderPatterns[$folderLabel], $folderEntries)).' file(s), at '.$folderPath; }
    $protectionRows[] = array('Label' => $folderLabel, 'Text' => $folderText, 'Failed' => $folderFailed); }
  $ReportSections['SectionsAfterDependencies'] = array('Protection' => $protectionRows);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ReportSections is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $protectionRows, $folderStatus, $folderEntries, $actionSettings, $scheduleRow, $checkRow, $folderPatterns, $scannerName, $folderLabel, $folderPath, $folderText, $actionLabel, $actionValue, $eventCoreState, $eventCoreVersion, $eventCoreNotice, $scannerIsUsable, $folderFailed);
  return $ReportSections; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the help -h prints what only this application knows.
// / Accepts nothing. Returns the description, the arguments, the sections & the address the Engine's showHelpInfo() prints, keyed by those names.
// / The help is the Engine's, so it lists the Engine's commands itself. This is a summary & deliberately not a manual.
function applicationHelpInfo() {
  // / Set variables.
  $HelpInfo = array(
    'Description' => 'A self hosted scanner for the files on a server.',
    'Arguments' => array(
      '  --app-scan PATH [SCANNER]   Scan a file or a folder. Root only.',
      '                              SCANNER names one scanner, or is all for every one installed.',
      '                              --detach after them runs the scan in the background.',
      '  --app-scan-status           Say whether a scan is running & how far it is. Root only.',
      '  --app-scan-stop [ID]        Ask the scan that is running to stop. Root only.',
      '  --app-scan-scheduled        Scan every path --Scheduled Scan Paths-- names, as its timer does. Root only.',
      '                              --setup --install-service writes the timer, & systemctl enables it.',
      '  --app-quarantine [ID]       List what is quarantined, or show one file. Root only.',
      '  --app-restore ID [FOLDER]   Put a quarantined file back, where it was or in FOLDER. Root only.',
      '  --app-purge ID              Remove a quarantined file for good. Asks first. Root only.',
      '  --app-events [DAYS] [SEVERITY]',
      '                              List what was done & found in the last DAYS days. Root only.',
      '                              SEVERITY is info, low, medium, high or critical, & is the least shown.',
      '  --app-event ID              Show everything one event holds, as JSON. Root only.',
      '  --app-coverage              Say which parts of HRProtect are watching, & which are not. Root only.',
      '                              --probe after it also hands each scanner a file to judge.',
      '  --app-coverage-scheduled    Look at each part as its timer does, & say which stopped watching since. Root only.',
      '                              --setup --install-service writes the timer, & systemctl enables it.'),
    'Sections' => array(
      'Scan exit status' => array(
        '  0                           Everything was read & nothing was found.',
        '  1                           Something infected or suspicious was found.',
        '  2                           The command could not run as it was given.',
        '  3                           Nothing was found, & not everything was read in full & judged by every scanner asked for.'),
      'Coverage exit status' => array(
        '  0                           Every part that is switched on is ready.',
        '  1                           A part is detached, refused or unable, no scanner is ready, or the scan folder could not be used.',
        '  2                           The parts were not listed.',
        '  3                           Nothing was found wanting, & --probe handed no scanner a file, because the scan folder was in use.',
        '                              --app-coverage-scheduled exits with 0, 1 or 2, as these say, & never with 3.'),
      'Documentation' => array(
        '  Documentation/ABOUT_SCANNING.txt             How a scan reads & judges files.',
        '  Documentation/ABOUT_QUARANTINE.txt           How a file is quarantined & put back.',
        '  Documentation/ABOUT_EVENTS.txt               What is recorded, where it is kept & how to read it.',
        '  Documentation/ABOUT_COVERAGE.txt             Which parts are watching, & how that is learned.',
        '  Documentation/ERROR_DESCRIPTIONS.txt         Every numbered error, its cause & its fix.',
        '  Documentation/CODING_CONVENTIONS.txt         Conventions this codebase follows.',
        '  Documentation/CHANGELOG.txt                  What changed & when.',
        '  Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt',
        '                                               What this application changed in the Engine & why.')),
    'Address' => 'https://github.com/zelon88/HRProtect');
  return $HelpInfo; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to tell the Engine which commands of this application systemd runs on a schedule, from v0.0.7. There are two from v0.0.8.
// / Accepts nothing. Returns the timers, each keyed by its name, as --Engine Timer Provider-- in engineConfig.php describes them.
// / The Engine's Setup Core writes a service & a timer for each, enables neither & knows nothing about what the command does.
// / The scan on a schedule reaches the whole host, because a scan that could not see a folder would call it clean.
// / What it scans is not said here. --app-scan-scheduled reads --Scheduled Scan Paths-- as it runs, so a path that is added is scanned by the next run & the unit never names a file.
// / A scan that found something has done its work, so the unit calls exit status 1 a success, as it calls 0.
// / One that could not run, or could not call everything it was given clean, has not, & the unit is then one systemd lists as failed.
// / The check of coverage on a schedule looks at this application's own parts & at nothing else on the server, so it is confined, as the Environment Manager's unit is.
// / It names no status but 0 a success. Coverage that is not whole leaves its unit failed, which is how an administrator is told without asking.
function applicationTimers() {
  // / Set variables.
  global $ScheduledScanCalendar, $ScheduledCoverageCalendar, $EnableMemoryProtection;
  $ApplicationTimers = array();
  $ApplicationTimers = array(
    'scan' => array('Description' => 'Scheduled scan', 'Argument' => '--app-scan-scheduled', 'Calendar' => (is_string($ScheduledScanCalendar) ? $ScheduledScanCalendar : ''), 'Document' => 'ABOUT_SCANNING.txt', 'Reach' => 'host', 'Success' => array(1)),
    'coverage' => array('Description' => 'Coverage check', 'Argument' => '--app-coverage-scheduled', 'Calendar' => (is_string($ScheduledCoverageCalendar) ? $ScheduledCoverageCalendar : ''), 'Document' => 'ABOUT_COVERAGE.txt', 'Reach' => 'confined'));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ApplicationTimers is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $ApplicationTimers; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the kind of filesystem a device number belongs to.
// / Accepts the device number lstat reports. Returns the kind, such as ext4, tmpfs or proc, or an empty string where it cannot be told.
// / The kernel lists every mounted filesystem in /proc/self/mountinfo, with its device as major:minor & its kind after a dash.
// / A device number packs the two together, twelve bits of major above eight of minor, with the rest of each above those.
// / A filesystem that numbers its files apart from its mount, as btrfs does for a subvolume, is in no line & is reported as unknown.
function filesystemKindOf($deviceNumber) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FilesystemKind = '';
  $mountLines = $lineParts = array();
  $mountLine = $deviceLabel = '';
  $deviceMajor = $deviceMinor = $dashAt = 0;
  $deviceMajor = (((int)$deviceNumber >> 8) & 0xfff) | (((int)$deviceNumber >> 32) & ~0xfff);
  $deviceMinor = ((int)$deviceNumber & 0xff) | (((int)$deviceNumber >> 12) & ~0xff);
  $deviceLabel = $deviceMajor.':'.$deviceMinor;
  $mountLines = @file('/proc/self/mountinfo', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  if (is_array($mountLines)) foreach ($mountLines as $mountLine) {
    $lineParts = explode(' ', (string)$mountLine);
    $dashAt = (int)array_search('-', $lineParts, TRUE);
    if (!isset($lineParts[2]) or $lineParts[2] !== $deviceLabel or $dashAt < 6 or !isset($lineParts[$dashAt + 1])) continue;
    $FilesystemKind = (string)$lineParts[$dashAt + 1];
    break; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $mountLines, $lineParts, $mountLine, $deviceLabel, $deviceMajor, $deviceMinor, $dashAt, $deviceNumber);
  return $FilesystemKind; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make sure a folder this application keeps to itself is there, & is root's alone.
// / Accepts the folder. Returns whether it is & the reason it is not, in that order.
// / -fp makes each of these folders & gives it the root-only role. One that is missing is made here, 0700, so a scan run before
// / -fp still has somewhere to work, but only below a folder nothing but root can change.
// / A folder that exists is never changed here, because giving a location its owner & its mode is the Engine's to do.
function claimPrivateFolder($folderPath) {
  // / Set variables.
  global $RunningAsRoot, $EnableMemoryProtection;
  $FolderIsPrivate = $parentIsTrusted = FALSE;
  $FolderNotice = $resolvedParent = $trustNotice = '';
  $folderStatus = array();
  $folderPath = rtrim((string)$folderPath, DIRECTORY_SEPARATOR);
  list ($parentIsTrusted, $resolvedParent, $trustNotice) = pathIsTrustedByRoot(dirname($folderPath));
  if ($RunningAsRoot && $parentIsTrusted && $resolvedParent === dirname($folderPath) && !file_exists($folderPath) && !is_link($folderPath)) @mkdir($folderPath, 0700);
  clearstatcache(TRUE, $folderPath);
  $folderStatus = @lstat($folderPath);
  if (!$RunningAsRoot) $FolderNotice = 'Only root keeps a folder to itself.';
  else if (!$parentIsTrusted or $resolvedParent !== dirname($folderPath)) $FolderNotice = 'Another account could replace '.$folderPath.'. '.$trustNotice;
  else if (!is_array($folderStatus) or ((int)$folderStatus['mode'] & 0170000) !== 0040000) $FolderNotice = $folderPath.' is not a folder & could not be made.';
  else if ((int)$folderStatus['uid'] !== 0 or ((int)$folderStatus['mode'] & 0077) !== 0) $FolderNotice = $folderPath.' can be opened by an account other than root. Run -fp as root.';
  else $FolderIsPrivate = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $parentIsTrusted, $resolvedParent, $trustNotice, $folderStatus, $folderPath);
  return array($FolderIsPrivate, $FolderNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say where the Event Core stands, without loading it.
// / Accepts nothing. Returns its state, the version it reports & what an administrator should be told, in that order.
// /   off        --Record Events-- is FALSE. Nothing is recorded or read, & a command that only records says nothing about it.
// /   detached   Resources/Cores/eventCore.php is not installed.
// /   refused    It is installed, & it reports no version or one this core does not pin.
// /   ready      It is installed & it is the version this core pins.
// / The version is read by the kernel's readComponentVersion(), so nothing of the file is executed.
// / -v asks this, & so does loadEventCore() before it loads anything. A fifth state, unable, is loadEventCore()'s to find.
function eventCoreStanding() {
  // / Set variables.
  global $RecordEvents, $RequiredEventCoreVersion, $EnableMemoryProtection;
  $CoreState = 'ready';
  $CoreVersion = $CoreNotice = '';
  $pinnedVersion = '';
  $pinnedVersion = ltrim(trim((string)$RequiredEventCoreVersion), 'vV');
  $CoreVersion = readComponentVersion('Cores'.DIRECTORY_SEPARATOR.'eventCore.php', 'EventCoreVersion');
  if (!isset($RecordEvents) or !$RecordEvents) {
    $CoreState = 'off';
    $CoreNotice = '--Record Events-- is FALSE in config.php.'; }
  else if ($CoreVersion === 'not installed') {
    $CoreState = 'detached';
    $CoreNotice = 'Resources/Cores/eventCore.php is not installed.'; }
  else if ($CoreVersion === 'no version') {
    $CoreState = 'refused';
    $CoreNotice = 'It reports no version.'; }
  else if ($CoreVersion !== $pinnedVersion) {
    $CoreState = 'refused';
    $CoreNotice = 'It reports v'.$CoreVersion.' & this core requires v'.$pinnedVersion.'.'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pinnedVersion);
  return array($CoreState, $CoreVersion, $CoreNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the Event Core, & to make sure the folder it keeps the record in is root's alone.
// / Accepts nothing. Returns whether an event can be kept or read, the state of the core & what an administrator should be told, in that order.
// / It is decided once for a command, in $EventCoreState, so a scan with a thousand findings asks once.
// / The core is loaded by the kernel's verifyCoreComponent(), which reads its version again & refuses a mismatch.
// / A core that is ready with a folder that cannot be made root's alone is the state unable.
// / Where the core is neither ready nor switched off, a warning says once that this command neither writes to the event record nor reads it.
// / Nothing fails because of it. A scan reads, judges, quarantines & reports exactly as it would have.
function loadEventCore() {
  // / Set variables.
  global $EventCoreState, $EventCoreNotice, $EventLoc, $RequiredEventCoreVersion, $EnableMemoryProtection;
  $EventCoreIsReady = $coreIsLoaded = $folderIsPrivate = FALSE;
  $coreState = $coreVersion = $coreNotice = $loadedVersion = $folderNotice = '';
  if ($EventCoreState === '') {
    list ($coreState, $coreVersion, $coreNotice) = eventCoreStanding();
    if ($coreState === 'ready') {
      list ($coreIsLoaded, $loadedVersion) = verifyCoreComponent('Event Core', 'Cores'.DIRECTORY_SEPARATOR.'eventCore.php', 'EventCoreVersion', $RequiredEventCoreVersion);
      if ($coreIsLoaded) list ($folderIsPrivate, $folderNotice) = claimPrivateFolder($EventLoc);
      if (!$coreIsLoaded) {
        $coreState = 'refused';
        $coreNotice = 'It could not be loaded.'; }
      else if (!$folderIsPrivate) {
        $coreState = 'unable';
        $coreNotice = $folderNotice; } }
    $EventCoreState = $coreState;
    $EventCoreNotice = $coreNotice;
    if ($EventCoreState !== 'ready' && $EventCoreState !== 'off') warningEntry('The event record is neither written to nor read by this command, because the Event Core is '.$EventCoreState.'. '.$EventCoreNotice); }
  $EventCoreIsReady = ($EventCoreState === 'ready');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coreIsLoaded, $folderIsPrivate, $coreState, $coreVersion, $coreNotice, $loadedVersion, $folderNotice);
  return array($EventCoreIsReady, $EventCoreState, $EventCoreNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hand an event to the Event Core, & to say once where one could not be written.
// / Accepts the facts of the event, as the Event Core's recordEvent() takes them. Returns whether the event was kept.
// / It is the one place this application keeps an event from, so whether the core is there is asked in one place.
// / An event that could not be written is a warning, once for a command, with the reason. A scan that finds a thousand files on a full disk says so once.
// / Nothing that calls this does anything differently because of what it returns. What a scan found is in its report either way.
function noteEvent($eventFacts) {
  // / Set variables.
  global $EventRecordFailed, $EnableMemoryProtection;
  $EventWasNoted = $coreIsReady = FALSE;
  $coreState = $coreNotice = $eventIdentifier = $recordNotice = '';
  list ($coreIsReady, $coreState, $coreNotice) = loadEventCore();
  if ($coreIsReady && function_exists('recordEvent')) {
    list ($EventWasNoted, $eventIdentifier, $recordNotice) = recordEvent($eventFacts);
    if (!$EventWasNoted && !$EventRecordFailed) {
      $EventRecordFailed = TRUE;
      warningEntry('An event could not be written to the event record, & no other that cannot be is said by this command. '.$recordNotice); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coreIsReady, $coreState, $coreNotice, $eventIdentifier, $recordNotice, $eventFacts);
  return $EventWasNoted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name a file in an event, once for a person & once for a program.
// / Accepts the path. Returns Path, the path made safe to print, & PathEncoded, its very bytes in base64, as a list keyed by those names.
// / A path made safe to print is no longer the name of the file where the name held anything else, or was long, so both are kept.
function eventPathFields($filePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PathFields = array();
  $PathFields = array('Path' => printableText((string)$filePath, TRUE), 'PathEncoded' => base64_encode((string)$filePath));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $filePath);
  return $PathFields; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep the event of a scan that could not start.
// / Accepts the path that was to be scanned, the reason the scan could not start & whether it was to run in the background, in that order.
// / Returns whether the event was kept.
// / A scan fails to start in four places, one in the foreground & three in the background, so the event is made in one.
// / A scan refused because another is running is not handed here, because nothing failed.
function noteScanFailure($targetPath, $failureNotice, $scanWasDetached) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FailureWasNoted = FALSE;
  $FailureWasNoted = noteEvent(array('Source' => 'scan', 'Kind' => 'scan.failed', 'Category' => 1, 'Severity' => 'medium', 'Summary' => 'A scan of '.printableText((string)$targetPath, TRUE).' could not start'.($scanWasDetached === TRUE ? ' in the background' : '').'. '.printableText((string)$failureNotice, TRUE), 'Subject' => eventPathFields($targetPath), 'Detail' => array('Notice' => (string)$failureNotice, 'Detached' => ($scanWasDetached === TRUE))));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $targetPath, $failureNotice, $scanWasDetached);
  return $FailureWasNoted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to begin the record of one scan.
// / Accepts nothing. Returns TRUE once the record is empty.
// /   $ScanTally        How many of each thing the scan met.
// /   $ScanFindings     Every file that was not clean, with what each scanner said & what was done.
// /   $ScanNotes        What an operator should be told that is not about one file.
// /   $ScanStopReason   Why the scan stopped early. Empty while it has no reason to.
// /   $ScanBatch        The files read so far that no scanner has judged yet, & $ScanBatchLoad is how many bytes they hold.
// /   $ScanStageCount   How many folders this scan has made to hand to a scanner, so each has a name of its own.
// /   $ScanIdentifier   The name of this scan, as the date, the time & twelve random hexadecimal digits. Empty until a scan has begun.
// /   $ScanIsDetached   Whether this scan runs in the background, as a worker.
// /   $ScanTargetPath   What is being scanned, & $ScanScannerNames is by what, & $ScanStartedAt is since when.
// /   $ScanStateSavedAt When this scan last wrote down how far it is, or tried to.
// /   $ScanStateFailed  Whether this scan has said that it could not, which it says once.
// /   $ScanSignalReceived  The number of the first signal to end that this scan was sent, or 0.
// /   $ScanWasToldToStop   Whether this scan obeyed a signal to end or --app-scan-stop, from v0.0.7. A run of several scans ends with such a scan.
// / They are globals because the walk, the staging & the judging each add to them, & a value two functions share is a global in this codebase.
function resetScanRecord() {
  // / Set variables.
  global $ScanTally, $ScanFindings, $ScanNotes, $ScanStopReason, $ScanBatch, $ScanBatchLoad, $ScanStageCount, $ScanIdentifier, $ScanIsDetached, $ScanTargetPath, $ScanScannerNames, $ScanStartedAt, $ScanStateSavedAt, $ScanStateFailed, $ScanSignalReceived, $ScanWasToldToStop, $ScanScannerHealth, $ScanScannersSetAside, $ScanCoverage, $EnableMemoryProtection;
  $RecordIsReset = FALSE;
  $ScanTally = array('Read' => 0, 'Clean' => 0, 'Partial' => 0, 'Infected' => 0, 'Suspicious' => 0, 'Incomplete' => 0, 'Quarantined' => 0, 'Folders' => 0, 'Links' => 0, 'Special' => 0, 'Elsewhere' => 0, 'ScannerRuns' => 0);
  $ScanFindings = $ScanNotes = $ScanBatch = array();
  // / What this scan has counted of each scanner, & the scanners it has set aside with the reason for each. A scan begins with every scanner trusted.
  $ScanScannerHealth = $ScanScannersSetAside = array();
  // / What was watching as this scan began, which performScan() asks gatherCoverage() for, & which is kept for the report.
  $ScanCoverage = array('Whole' => FALSE, 'Parts' => array(), 'Notes' => array());
  $ScanStopReason = $ScanIdentifier = $ScanTargetPath = '';
  $ScanScannerNames = array();
  $ScanIsDetached = $ScanStateFailed = $ScanWasToldToStop = FALSE;
  $ScanBatchLoad = $ScanStageCount = $ScanStartedAt = $ScanStateSavedAt = $ScanSignalReceived = 0;
  $RecordIsReset = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $RecordIsReset; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide which scanners a scan runs.
// / Accepts the scanner the operator named, which may be empty. Returns whether at least one can run, their names & the reason none can, in that order.
// / An empty name means --Default Virus Scanner--. The name all means every scanner this server has installed, & one that is not
// / installed is left out with a warning rather than failing the scan, because the others still can.
// / A scanner named on its own that cannot run is a refusal, because a scan that silently used another would not be the scan that was asked for.
// / A name is not a path, so it is sanitized like any other input.
function resolveScanners($requestedScanner) {
  // / Set variables.
  global $Pipelines, $DefaultVirusScanner, $EnableMemoryProtection;
  $ScannersAreResolved = $nameIsSanitized = FALSE;
  $ScannerNames = $pipelineRecord = array();
  $ScannerNotice = $wantedScanner = $folderName = $familyName = '';
  list ($wantedScanner, $nameIsSanitized) = sanitize((string)$requestedScanner, TRUE);
  $wantedScanner = strtolower(trim((string)$wantedScanner));
  if ($wantedScanner === '') $wantedScanner = strtolower(trim((string)$DefaultVirusScanner));
  if (!function_exists('scannerIsInstalled') or !is_array($Pipelines)) $ScannerNotice = 'The Pipeline Core is not loaded, so no scanner can be run.';
  else if ($wantedScanner === 'all') {
    foreach ($Pipelines as $folderName => $pipelineRecord) {
      if (!is_array($pipelineRecord) or (string)($pipelineRecord['Kind'] ?? '') !== 'scanner') continue;
      redeclare($familyName, strtolower((string)($pipelineRecord['Family'] ?? '')));
      if ($familyName === '' or in_array($familyName, $ScannerNames, TRUE)) continue;
      if (scannerIsInstalled($familyName)) $ScannerNames[] = $familyName;
      else warningEntry('The '.$familyName.' scanner is not installed on this server, so a scan with every scanner runs without it.'); }
    if (count($ScannerNames) === 0) $ScannerNotice = 'No scanner is installed on this server. Run  --setup --check-depends  to see what each needs.'; }
  else if (scannerPipelineFolder($wantedScanner) === '') $ScannerNotice = 'There is no scanner called '.printableText($wantedScanner, TRUE).'. Run  --pipeline --list  to see the scanners this installation has.';
  else if (!scannerIsInstalled($wantedScanner)) $ScannerNotice = 'The '.$wantedScanner.' scanner is not installed on this server. Run  --setup --check-depends  to see what it needs.';
  else $ScannerNames[] = $wantedScanner;
  $ScannersAreResolved = (count($ScannerNames) > 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $nameIsSanitized, $pipelineRecord, $wantedScanner, $folderName, $familyName, $requestedScanner);
  return array($ScannersAreResolved, $ScannerNames, $ScannerNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether a path can be scanned.
// / Accepts the path the operator named. Returns whether it can be, the real path & the reason it cannot, in that order.
// / The path is sanitized by the kernel's sanitizePath(), which accepts a path whole or refuses it whole.
// / It is then resolved once, here, so every link in what the operator typed is followed now & none is followed afterwards.
// / examineScanTarget() decides whether what it resolved to is something a scan reads.
function resolveScanTarget($requestedPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TargetIsUsable = $pathIsSanitized = FALSE;
  $TargetPath = $TargetNotice = $examineNotice = '';
  list ($requestedPath, $pathIsSanitized) = sanitizePath($requestedPath, FALSE);
  if (trim($requestedPath) !== '') $TargetPath = (string)@realpath($requestedPath);
  if ($TargetPath !== '') list ($TargetIsUsable, $examineNotice) = examineScanTarget($TargetPath);
  if (!$pathIsSanitized) $TargetNotice = 'That path was refused. A path holds no control character, names no stream such as phar://, & is no longer than PHP opens.';
  else if (trim($requestedPath) === '') $TargetNotice = 'Name the file or the folder to scan.';
  else if ($TargetPath === '') $TargetNotice = printableText($requestedPath, TRUE).' does not exist, or cannot be reached.';
  else $TargetNotice = $examineNotice;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pathIsSanitized, $examineNotice, $requestedPath);
  return array($TargetIsUsable, $TargetPath, $TargetNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether a real path is something a scan reads.
// / Accepts the path, already resolved. Returns whether it is & the reason it is not, in that order.
// / A scan reads a file or a folder. A filesystem the kernel fills, such as /proc, is never scanned, because reading a file there asks the kernel a question instead of reading a disk.
// / It is recognized by its kind, wherever it is mounted, so the shared memory folder below /dev can be scanned & /dev cannot.
// / A scan in the background is handed a path that was resolved before it began, so it asks this & does not resolve the path again.
function examineScanTarget($targetPath) {
  // / Set variables.
  global $KernelFilesystems, $EnableMemoryProtection;
  $TargetIsUsable = FALSE;
  $TargetNotice = $filesystemKind = '';
  $targetStatus = array();
  $targetType = 0;
  clearstatcache(TRUE);
  if ((string)$targetPath !== '' && substr((string)$targetPath, 0, 1) === DIRECTORY_SEPARATOR && strpos((string)$targetPath, "\0") === FALSE) $targetStatus = @lstat((string)$targetPath);
  if (is_array($targetStatus) && isset($targetStatus['mode'])) {
    $targetType = ((int)$targetStatus['mode'] & 0170000);
    $filesystemKind = filesystemKindOf($targetStatus['dev']); }
  if ($targetType === 0) $TargetNotice = printableText($targetPath, TRUE).' does not exist, or cannot be reached.';
  else if ($targetType !== 0040000 && $targetType !== 0100000) $TargetNotice = printableText($targetPath, TRUE).' is neither a file nor a folder.';
  else if (in_array($filesystemKind, $KernelFilesystems, TRUE)) $TargetNotice = printableText($targetPath, TRUE).' is on a '.$filesystemKind.' filesystem, which the kernel fills rather than a disk, so it is never scanned.';
  else $TargetIsUsable = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $filesystemKind, $targetStatus, $targetType, $targetPath);
  return array($TargetIsUsable, $TargetNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether text is the identifier of a scan.
// / Accepts the text. Returns TRUE when it is the date, the time & twelve random hexadecimal digits, which is what a scan is named.
// / An identifier becomes part of the name of a file & of a logfile, so anything else is refused before it names one.
function scanIdentifierIsValid($scanIdentifier) {
  // / Set variables.
  global $EnableMemoryProtection;
  $IdentifierIsValid = FALSE;
  $IdentifierIsValid = (is_string($scanIdentifier) && preg_match('/^[0-9]{8}-[0-9]{6}-[a-f0-9]{12}$/D', $scanIdentifier) === 1);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scanIdentifier);
  return $IdentifierIsValid; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the worker this process is, where it is one.
// / Accepts nothing. Returns the identifier of the scan this process was started to run, or an empty string.
// / A scan in the background is started as --app-scan-worker & an identifier, & the kernel names its logfile from that identifier.
// / The kernel does so as it verifies the logging environment, so this is asked before then, which is before the command line is read.
// / Only a command line names a worker. A web request names none, whatever it carries.
// / The command is matched as the handler matches it, so one that sanitize() had to change names no worker, & its refusal is logged where every refusal is.
function scanWorkerIdentifier() {
  // / Set variables.
  global $RunningFromCLI, $EnableMemoryProtection;
  $WorkerIdentifier = '';
  $typedCommand = $workerCommand = $workerValue = '';
  $commandIsSanitized = $valueIsSanitized = FALSE;
  if (isset($RunningFromCLI) && $RunningFromCLI && isset($_SERVER['argv'][1]) && isset($_SERVER['argv'][2]) && is_string($_SERVER['argv'][1]) && is_string($_SERVER['argv'][2])) {
    $typedCommand = strtolower(trim($_SERVER['argv'][1]));
    list ($workerCommand, $commandIsSanitized) = sanitize($typedCommand, TRUE);
    list ($workerValue, $valueIsSanitized) = sanitize($_SERVER['argv'][2], TRUE);
    if ($commandIsSanitized && '--'.$workerCommand === $typedCommand && $workerCommand === 'app-scan-worker' && scanIdentifierIsValid($workerValue)) $WorkerIdentifier = (string)$workerValue; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $typedCommand, $workerCommand, $workerValue, $commandIsSanitized, $valueIsSanitized);
  return $WorkerIdentifier; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the boot this server is on.
// / Accepts nothing. Returns the identifier the kernel gives each boot, or an empty string where it gives none.
// / A process is known by its number & by when it started, & both are counted from when the server started.
// / So what a scan wrote down before the server was restarted could name a process that exists now. A scan is running only on the boot it wrote its state on.
function currentBootIdentifier() {
  // / Set variables.
  global $EnableMemoryProtection;
  $BootIdentifier = $bootText = '';
  $bootText = trim((string)@file_get_contents('/proc/sys/kernel/random/boot_id'));
  if (preg_match('/^[a-f0-9-]{36}$/D', $bootText) === 1) $BootIdentifier = $bootText;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $bootText);
  return $BootIdentifier; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write down what the scan that is running has done so far.
// / Accepts whether the scan is running or finished, the exit status it earned & the path of its report, in that order.
// / Returns whether it was written & the reason it was not, in that order.
// / It is one file, scan.state, 0600, in the scan folder, which only root can open. The kernel's writeFileWithoutFollowing() puts each new copy in place whole.
// / --app-scan-status reads it, & so does whatever would start or stop a scan.
// / A scan is known by its process & by when the kernel says that process started, as the Engine knows a worker, because a process number alone is used again.
// / Both begin again when the server does, so the boot is written down as well.
function saveScanState($scanPhase, $exitStatus, $reportPath) {
  // / Set variables.
  global $ScanIdentifier, $ScanIsDetached, $ScanTargetPath, $ScanScannerNames, $ScanStartedAt, $ScanStateSavedAt, $ScanStateFile, $ScanTally, $ScanStopReason, $LogFile, $EnableMemoryProtection;
  $StateWasSaved = FALSE;
  $SaveNotice = $stateText = '';
  $scanState = array();
  $scanState = array(
    'Id' => (string)$ScanIdentifier,
    'Phase' => ($scanPhase === 'finished') ? 'finished' : 'running',
    'Pid' => (int)getmypid(),
    'ProcessStartTime' => (int)readProcessStartTime((int)getmypid()),
    'BootId' => currentBootIdentifier(),
    'Detached' => (bool)$ScanIsDetached,
    'Target' => printableText($ScanTargetPath, TRUE),
    'TargetEncoded' => base64_encode((string)$ScanTargetPath),
    'Scanners' => array_values((array)$ScanScannerNames),
    'StartedAt' => (int)$ScanStartedAt,
    'UpdatedAt' => time(),
    'Tally' => (array)$ScanTally,
    'StopReason' => (string)$ScanStopReason,
    'LogFile' => (string)$LogFile,
    'ExitStatus' => (int)$exitStatus,
    'ReportPath' => (string)$reportPath);
  $stateText = (string)json_encode($scanState, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
  if ($stateText === '') $SaveNotice = 'What the scan has done could not be written as JSON.';
  else list ($StateWasSaved, $SaveNotice) = writeFileWithoutFollowing($ScanStateFile, $stateText.PHP_EOL, 0600);
  // / The time is kept whether or not it was written, so a scan that cannot write does not try again for every file it reads.
  $ScanStateSavedAt = time();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stateText, $scanState, $scanPhase, $exitStatus, $reportPath);
  return array($StateWasSaved, $SaveNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write down how far the scan is, where it has not done so for five seconds.
// / Accepts nothing. Returns TRUE where it wrote.
// / It is asked between two files & between two runs of a scanner, so what --app-scan-status shows is seldom more than one run of a scanner old.
// / A scan that cannot write goes on scanning, because what it finds is still logged, acted on & reported. It says so once, as a warning.
function noteScanProgress() {
  // / Set variables.
  global $ScanIdentifier, $ScanStateSavedAt, $ScanStateFailed, $EnableMemoryProtection;
  $ProgressWasNoted = FALSE;
  $saveNotice = '';
  if ((string)$ScanIdentifier !== '' && time() - (int)$ScanStateSavedAt >= 5) {
    list ($ProgressWasNoted, $saveNotice) = saveScanState('running', 0, '');
    if (!$ProgressWasNoted && !$ScanStateFailed) {
      $ScanStateFailed = TRUE;
      warningEntry('The scan '.$ScanIdentifier.' could not write down how far it is, so --app-scan-status may show less than it has done. '.$saveNotice); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $saveNotice);
  return $ProgressWasNoted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what the last scan wrote down, & to decide whether that scan is still running.
// / Accepts nothing. Returns whether a state was read, the state & whether its scan is running, in that order.
// / A scan is running when the state says so, it was written on this boot, its process exists & that process started when the state says it did.
// / A state that says running, whose process is gone, was left by a scan that was killed or failed, which the caller says.
// / Every field is checked before it is believed, as a record of the quarantine is.
function readScanState() {
  // / Set variables.
  global $ScanStateFile, $EnableMemoryProtection;
  $StateWasRead = $ScanIsRunning = FALSE;
  $ScanState = array();
  $stateText = $readNotice = '';
  $decodedState = NULL;
  $fileWasRead = FALSE;
  list ($fileWasRead, $stateText, $readNotice) = readFileWithoutFollowing($ScanStateFile, 1048576);
  if ($fileWasRead) $decodedState = json_decode((string)$stateText, TRUE);
  if (is_array($decodedState) && scanIdentifierIsValid($decodedState['Id'] ?? '') && in_array($decodedState['Phase'] ?? '', array('running', 'finished'), TRUE)
    && is_int($decodedState['Pid'] ?? NULL) && is_int($decodedState['ProcessStartTime'] ?? NULL) && is_string($decodedState['BootId'] ?? NULL) && is_int($decodedState['StartedAt'] ?? NULL) && is_int($decodedState['UpdatedAt'] ?? NULL) && is_int($decodedState['ExitStatus'] ?? NULL)
    && is_bool($decodedState['Detached'] ?? NULL) && is_array($decodedState['Tally'] ?? NULL) && is_array($decodedState['Scanners'] ?? NULL)
    && is_string($decodedState['TargetEncoded'] ?? NULL) && is_string($decodedState['StopReason'] ?? NULL) && is_string($decodedState['LogFile'] ?? NULL) && is_string($decodedState['ReportPath'] ?? NULL)) {
    $StateWasRead = TRUE;
    $ScanState = $decodedState;
    $ScanIsRunning = ($ScanState['Phase'] === 'running' && $ScanState['Pid'] > 1 && $ScanState['ProcessStartTime'] > 0 && $ScanState['BootId'] === currentBootIdentifier() && managerProcessIsAlive($ScanState['Pid']) && readProcessStartTime($ScanState['Pid']) === $ScanState['ProcessStartTime']); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stateText, $readNotice, $decodedState, $fileWasRead);
  return array($StateWasRead, $ScanState, $ScanIsRunning); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function PHP calls when a scan is sent a signal to end.
// / Accepts the number of the signal. Returns TRUE where it was the first, which is the one that is noted.
// / It notes the signal & does nothing else. scanShouldStop() makes a reason to stop of it, between two files or two runs of a scanner.
// / PHP runs this between two of its own instructions & never inside one. So nothing is interrupted half done, & a signal sent while a scanner runs
// / is noted when that scanner returns. A scan that must end sooner is sent KILL, which nothing can handle, & ends as it would have without this.
function noteScanSignal($signalNumber) {
  // / Set variables.
  global $ScanSignalReceived, $EnableMemoryProtection;
  $SignalWasNoted = FALSE;
  if ((int)$ScanSignalReceived === 0) {
    $ScanSignalReceived = (int)$signalNumber;
    $SignalWasNoted = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $signalNumber);
  return $SignalWasNoted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to have a scan end itself where it is sent a signal to end, or to stop doing so.
// / Accepts TRUE to begin & FALSE to give each signal back what it does by default. Returns TRUE where PHP did as it was asked, which needs pcntl.
// / TERM is what kill, a service manager & the Engine's terminateWorkerProcess() send. INT is Ctrl+C at a terminal. HUP is a terminal that went away.
// / Without this each ends a scan where it stands. No report is written, what it staged stays until the next scan, & scan.state names a process that is gone.
// / A signal this process was started ignoring is left ignored, so a scan started under nohup still outlives its terminal.
// / The kernel lists the ignored signals in /proc/self/status as a mask, one bit for each, because PHP knows only the handlers it was given itself.
// / The last four digits of the mask hold the first sixteen signals, which these three are among.
// / $ScanSignalsWatched remembers which signals this set, so only those are given back.
// / A scanner is a process of its own & is not interrupted by this. Where the signal reached it as well, as Ctrl+C does, it ends without a verdict,
// / & what it was handed is counted as not read in full.
function watchForScanSignals($watchSignals) {
  // / Set variables.
  global $ScanSignalsWatched, $EnableMemoryProtection;
  $SignalsAreSet = FALSE;
  $statusText = '';
  $statusMatch = array();
  $ignoredSignals = $signalNumber = 0;
  if (!isset($ScanSignalsWatched) or !is_array($ScanSignalsWatched)) $ScanSignalsWatched = array();
  if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal') && defined('SIGTERM') && defined('SIGINT') && defined('SIGHUP')) {
    $SignalsAreSet = TRUE;
    if ($watchSignals) {
      $statusText = (string)@file_get_contents('/proc/self/status');
      if (preg_match('/^SigIgn:\s*([0-9a-f]+)\s*$/mi', $statusText, $statusMatch) === 1) $ignoredSignals = (int)hexdec(substr($statusMatch[1], -4));
      pcntl_async_signals(TRUE);
      foreach (array(SIGTERM, SIGINT, SIGHUP) as $signalNumber) {
        if (in_array($signalNumber, $ScanSignalsWatched, TRUE) or (($ignoredSignals >> ($signalNumber - 1)) & 1) === 1) continue;
        if (@pcntl_signal($signalNumber, 'noteScanSignal')) $ScanSignalsWatched[] = $signalNumber;
        else $SignalsAreSet = FALSE; } }
    else {
      foreach ($ScanSignalsWatched as $signalNumber) if (!@pcntl_signal((int)$signalNumber, SIG_DFL)) $SignalsAreSet = FALSE;
      $ScanSignalsWatched = array(); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $statusText, $statusMatch, $ignoredSignals, $signalNumber, $watchSignals);
  return $SignalsAreSet; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to learn whether the scan that is running should stop.
// / Accepts nothing. Returns TRUE once it should, & gives the scan its reason for stopping the first time.
// / --app-scan-stop asks by writing the identifier of the scan into scan.stop, in the scan folder.
// / A scan obeys only its own identifier, so a request an earlier scan left stops nothing.
// / A signal to end that noteScanSignal() noted is obeyed the same way.
// / It is asked between two files & between two runs of a scanner. A file is never left half read, & what was staged & not judged is not called clean.
// / A scan that is told to stop says so in $ScanWasToldToStop, from v0.0.7, so that a run of several scans ends with it. A scan that stops itself does not.
function scanShouldStop() {
  // / Set variables.
  global $ScanIdentifier, $ScanStopFile, $ScanStopReason, $ScanSignalReceived, $ScanWasToldToStop, $EnableMemoryProtection;
  $StopWasAsked = FALSE;
  $stopText = $readNotice = $signalName = '';
  $fileWasRead = FALSE;
  $signalNames = array();
  if ((int)$ScanSignalReceived !== 0) {
    $StopWasAsked = TRUE;
    if ($ScanStopReason === '') {
      $signalNames = array(1 => 'HUP', 2 => 'INT', 15 => 'TERM');
      $signalName = isset($signalNames[(int)$ScanSignalReceived]) ? $signalNames[(int)$ScanSignalReceived] : (string)(int)$ScanSignalReceived;
      $ScanStopReason = 'The scan was sent the signal '.$signalName.' & stopped. What it had not read was not scanned.';
      warningEntry('The scan '.$ScanIdentifier.' was sent the signal '.$signalName.' & stopped before it had read everything.'); } }
  else {
    clearstatcache(TRUE, (string)$ScanStopFile);
    if ((string)$ScanIdentifier !== '' && (string)$ScanStopFile !== '' && is_array(@lstat((string)$ScanStopFile))) {
      list ($fileWasRead, $stopText, $readNotice) = readFileWithoutFollowing($ScanStopFile, 64);
      $StopWasAsked = ($fileWasRead && trim((string)$stopText) === (string)$ScanIdentifier); }
    if ($StopWasAsked && $ScanStopReason === '') {
      $ScanStopReason = 'The scan was stopped by an administrator. What it had not read was not scanned.';
      warningEntry('The scan '.$ScanIdentifier.' was stopped by an administrator before it had read everything.'); } }
  if ($StopWasAsked) $ScanWasToldToStop = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stopText, $readNotice, $signalName, $fileWasRead, $signalNames);
  return $StopWasAsked; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a file the name it is handed to a scanner under.
// / Accepts the name the file has. Returns that name with every character but a letter, a digit, a dot, a dash & an underscore made an underscore.
// / A scanner prints the name of what it scans, & what it prints is read back, so a name is never handed over as its maker wrote it.
// / What is left still ends as the file ends, so a scanner that judges a file by its extension judges it as it would where it lives.
// / A long name keeps both of its ends. A name that would begin with a dash, or be nothing, a dot or two dots, is given a plain one.
function stagedNameFor($entryName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StagedName = '';
  $StagedName = (string)preg_replace('/[^A-Za-z0-9._-]/', '_', (string)$entryName);
  if (strlen($StagedName) > 120) $StagedName = substr($StagedName, 0, 60).substr($StagedName, -60);
  $StagedName = ltrim($StagedName, '-');
  if ($StagedName === '' or $StagedName === '.' or $StagedName === '..') $StagedName = 'file';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryName);
  return $StagedName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to record a path a scan could not read, as a finding of its own.
// / Accepts the path & the reason, in that order. Returns TRUE once it is recorded.
// / What was not read is not known to be clean, so it is named & counted as incomplete, & the scan's exit status says so.
// / Reaching --Maximum Scan Findings-- stops the scan, because every finding is held in memory until the report is written.
function recordUnreadPath($unreadPath, $unreadReason) {
  // / Set variables.
  global $ScanFindings, $ScanTally, $ScanStopReason, $MaxScanFindings, $EnableMemoryProtection;
  $PathWasRecorded = FALSE;
  $ScanFindings[] = array('Path' => (string)$unreadPath, 'Verdict' => 'incomplete', 'Scanners' => array(), 'Lines' => array((string)$unreadReason), 'Outcome' => 'reported', 'QuarantineId' => '', 'Notice' => '');
  $ScanTally['Incomplete']++;
  if (count($ScanFindings) >= max(1, (int)$MaxScanFindings) && $ScanStopReason === '') $ScanStopReason = 'The scan stopped after '.count($ScanFindings).' findings, which is --Maximum Scan Findings--. What it had not reached was not scanned.';
  $PathWasRecorded = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $unreadPath, $unreadReason);
  return $PathWasRecorded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to copy one file into the batch the scanners are handed next.
// / Accepts the name of the file in the folder the process is in, what lstat said of it & the path it is known by, in that order.
// / Returns whether it was copied & the reason it was not, in that order.
// /
// / No scanner is ever shown a file where it lives. Root reads the file & a scanner is handed the copy, for three reasons.
// / A sandboxed scanner is root only inside its own namespace, so it cannot read a file another account keeps to itself, & would call a folder it could not read clean.
// / A scanner shown a file where it lives is shown the whole folder that file is in, & a scanner that parses a hostile file is assumed to be exploitable.
// / A scanner prints the name of what it scans, & the copy has a name this application chose.
// /
// / The file is opened by name from the folder the walk holds. PHP opens a whole path, so the open handle is compared with what lstat
// / showed, by device & inode, before a byte is read, & a name swapped for a link in between is refused. It is opened without blocking,
// / so a FIFO swapped in cannot hold the scan.
// / No more than the size lstat reported is copied, so a file that is being written to cannot fill the scan folder, & a file that came up short changed & is not judged.
// / Each copy has a folder of its own, named by a number, so two files with one name never meet & a set of them can be split by moving folders.
function stageFileForScan($entryName, $entryStatus, $entryPath) {
  // / Set variables.
  global $ScanStageDir, $ScanStageCount, $ScanBatch, $ScanBatchLoad, $ScanTally, $EnableMemoryProtection;
  $FileWasStaged = FALSE;
  $StageNotice = $stageFolder = $stagedPath = '';
  $sourceHandle = $targetHandle = $copiedBytes = $freeBytes = FALSE;
  $handleStatus = array();
  $previousMask = $fileSize = 0;
  $fileSize = (int)$entryStatus['size'];
  $sourceHandle = @fopen((string)$entryName, 'rn');
  if (is_resource($sourceHandle)) $handleStatus = @fstat($sourceHandle);
  $freeBytes = @disk_free_space($ScanStageDir);
  if (!is_resource($sourceHandle) or !is_array($handleStatus) or $handleStatus['dev'] !== $entryStatus['dev'] or $handleStatus['ino'] !== $entryStatus['ino'] or ((int)$handleStatus['mode'] & 0170000) !== 0100000) $StageNotice = 'It could not be opened, or it changed as it was opened.';
  else if ($freeBytes !== FALSE && $freeBytes < $fileSize + 67108864) $StageNotice = 'The scan folder has no room to read it into.';
  else {
    $ScanStageCount++;
    $stageFolder = $ScanStageDir.DIRECTORY_SEPARATOR.sprintf('%09d', $ScanStageCount);
    $stagedPath = $stageFolder.DIRECTORY_SEPARATOR.stagedNameFor($entryName);
    $previousMask = umask(0077);
    if (@mkdir($stageFolder, 0700)) $targetHandle = @fopen($stagedPath, 'x');
    umask($previousMask);
    if (!is_resource($targetHandle)) $StageNotice = 'The scan folder could not be written.';
    else {
      $copiedBytes = ($fileSize > 0) ? @stream_copy_to_stream($sourceHandle, $targetHandle, $fileSize) : 0;
      @fclose($targetHandle);
      if ($copiedBytes !== $fileSize) $StageNotice = 'It changed while it was being read.';
      else {
        $ScanBatch[] = array('Path' => (string)$entryPath, 'Folder' => $stageFolder, 'Staged' => $stagedPath, 'Identity' => array('Device' => $entryStatus['dev'], 'Inode' => $entryStatus['ino'], 'Size' => $entryStatus['size'], 'Modified' => $entryStatus['mtime']));
        $ScanBatchLoad = $ScanBatchLoad + $fileSize;
        $ScanTally['Read']++;
        $FileWasStaged = TRUE; } }
    // / A copy that is not whole is taken away again, by the two names this call made.
    if (!$FileWasStaged) {
      @unlink($stagedPath);
      @rmdir($stageFolder); } }
  if (is_resource($sourceHandle)) @fclose($sourceHandle);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stageFolder, $stagedPath, $sourceHandle, $targetHandle, $copiedBytes, $freeBytes, $handleStatus, $previousMask, $fileSize, $entryName, $entryStatus, $entryPath);
  return array($FileWasStaged, $StageNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to record a file a scanner did not call clean, & to do with it what config.php says.
// / Accepts the staged file, its verdict, the verdict of each scanner that did not call it clean & what each said, in that order.
// / Returns TRUE once the finding is recorded.
// / An infected file is given --Infected File Action-- & a suspicious one --Suspicious File Action--. A file a scanner could not finish is only ever reported.
// / A setting that names no action falls back to report, which changes nothing, & a warning says so.
// / A file is quarantined by the Quarantine pipeline, which is handed what the file was when it was read, so a file that has changed since is left where it is.
// / What a scan finds is a warning, because a threat this application met & dealt with is what an administrator should know & is no fault of the application.
// / A file that should have been quarantined & was not is an error, because it is still where it was.
// / An infected or a suspicious file is also an event, with the sentence the log was given as its summary. A file a scanner could not finish is not one.
// / A file that should have been quarantined & was not is still where it can do harm, so its event is a step more severe.
// / The event holds the first eight lines the scanners printed about the file & how many there were, so its Detail always fits one line of the record.
// / The report of the scan holds every line.
function recordScanFinding($stagedFile, $fileVerdict, $scannerVerdicts, $verdictLines) {
  // / Set variables.
  global $ScanFindings, $ScanTally, $ScanStopReason, $ScanIdentifier, $MaxScanFindings, $InfectedFileAction, $SuspiciousFileAction, $FileActions, $QuarantineLoc, $Lol, $EnableMemoryProtection;
  $FindingWasRecorded = $pipelineIsReady = $fileWasQuarantined = $eventWasNoted = FALSE;
  $fileAction = $fileOutcome = $quarantineId = $actionNotice = $entryPointName = $shownPath = $findingSentence = $eventSeverity = '';
  $shownPath = printableText($stagedFile['Path'], TRUE);
  $fileAction = $fileOutcome = 'report';
  if ($fileVerdict === 'infected') $fileAction = strtolower(trim((string)$InfectedFileAction));
  else if ($fileVerdict === 'suspicious') $fileAction = strtolower(trim((string)$SuspiciousFileAction));
  if (!in_array($fileAction, $FileActions, TRUE)) {
    $actionNotice = 'The action configured for a file that is '.$fileVerdict.' is neither '.implode(' nor ', $FileActions).', so the file was reported & left where it is. Correct it in config.php.';
    warningEntry($actionNotice);
    $fileAction = 'report'; }
  if ($fileAction === 'quarantine') {
    list ($pipelineIsReady, $entryPointName) = loadPipelineCore('Quarantine');
    if ($pipelineIsReady) list ($fileWasQuarantined, $quarantineId, $actionNotice) = $entryPointName('quarantine', $QuarantineLoc, array('Path' => $stagedFile['Path'], 'Identity' => $stagedFile['Identity'], 'Details' => array('Verdict' => $fileVerdict, 'Scanners' => $scannerVerdicts, 'Lines' => $verdictLines)));
    else $actionNotice = 'The Quarantine pipeline could not be loaded.';
    if (!$fileWasQuarantined) errorEntry('A file that is '.$fileVerdict.' could not be quarantined & is still at '.$shownPath.'! '.$actionNotice, 50002, FALSE); }
  $fileOutcome = $fileWasQuarantined ? 'quarantined' : ($fileAction === 'quarantine' ? 'left' : 'reported');
  $ScanFindings[] = array('Path' => (string)$stagedFile['Path'], 'Verdict' => (string)$fileVerdict, 'Scanners' => $scannerVerdicts, 'Lines' => $verdictLines, 'Outcome' => $fileOutcome, 'QuarantineId' => (string)$quarantineId, 'Notice' => (string)$actionNotice);
  $ScanTally[ucfirst((string)$fileVerdict)]++;
  if ($fileWasQuarantined) $ScanTally['Quarantined']++;
  $findingSentence = 'A scan found '.$shownPath.' '.$fileVerdict.($fileWasQuarantined ? ' & quarantined it as '.$quarantineId : ($fileOutcome === 'left' ? ' & could not quarantine it' : ' & left it where it is, as config.php says')).'.';
  if ($fileVerdict !== 'incomplete') warningEntry($findingSentence);
  if ($fileVerdict === 'infected') $eventSeverity = ($fileOutcome === 'left') ? 'critical' : 'high';
  else if ($fileVerdict === 'suspicious') $eventSeverity = ($fileOutcome === 'left') ? 'high' : 'medium';
  if ($eventSeverity !== '') $eventWasNoted = noteEvent(array('Source' => 'scan', 'Kind' => 'file.'.$fileVerdict, 'Category' => 1, 'Severity' => $eventSeverity, 'Summary' => $findingSentence, 'Subject' => array_merge(eventPathFields($stagedFile['Path']), array('ScanId' => (string)$ScanIdentifier, 'QuarantineId' => (string)$quarantineId)), 'Detail' => array('Outcome' => $fileOutcome, 'Scanners' => (array)$scannerVerdicts, 'Lines' => array_slice(array_values((array)$verdictLines), 0, 8), 'LineCount' => count((array)$verdictLines), 'Notice' => (string)$actionNotice)));
  // / A finding is shown as it is made, so an operator watching a long scan is not kept waiting for the end to learn of it.
  print('  '.str_pad(ucfirst((string)$fileVerdict), 12).$shownPath.($fileWasQuarantined ? '  ->  quarantined as '.$quarantineId : '').$Lol);
  if (count($ScanFindings) >= max(1, (int)$MaxScanFindings) && $ScanStopReason === '') $ScanStopReason = 'The scan stopped after '.count($ScanFindings).' findings, which is --Maximum Scan Findings--. What it had not reached was not scanned.';
  $FindingWasRecorded = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineIsReady, $fileWasQuarantined, $eventWasNoted, $fileAction, $fileOutcome, $quarantineId, $actionNotice, $entryPointName, $shownPath, $findingSentence, $eventSeverity, $stagedFile, $fileVerdict, $scannerVerdicts, $verdictLines);
  return $FindingWasRecorded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to learn whether a scanner is working, by handing it a file of this application's own.
// / Accepts the name of the scanner. Returns TRUE where the file could be made, TRUE where the scanner judged it, & the verdict it gave, in that order.
// /
// / The file is made in the folder a scan stages into, which only root can open. It holds one sentence, & is removed again.
// / It is named hrprotect-scanner-check.txt, so that what a scanner's pipeline logs of it is not taken for a file somebody was having scanned.
// / A scanner that calls it clean, suspicious or infected has judged it, & so is working. Which of the three it said is not acted on here.
// / A scanner that leaves it unfinished, or says nothing of it, is not working, because nothing about this file could be the reason.
// / No file of anybody else's is handed over, so nothing that is scanned can make a scanner look as if it were not working.
// / Where the file could not be made the scanner was asked nothing, & the first return value says so, so that no scanner is blamed for it.
function probeScanner($scannerName) {
  // / Set variables.
  global $ScanStageDir, $ScanStageCount, $ScanTally, $EnableMemoryProtection;
  $ProbeWasMade = $ScannerCanJudge = $scanCompleted = $threatWasFound = $fileWasRemoved = FALSE;
  $ProbeVerdict = $probeFolder = $probePath = $writeNotice = $removalNotice = $scannerUsed = '';
  $scanFindings = $scanVerdicts = array();
  // / The folder is named as a set is, by the count of what this scan has staged, so no two are ever alike.
  $ScanStageCount = (int)$ScanStageCount + 1;
  $probeFolder = (string)$ScanStageDir.DIRECTORY_SEPARATOR.'probe-'.sprintf('%09d', $ScanStageCount);
  $probePath = $probeFolder.DIRECTORY_SEPARATOR.'hrprotect-scanner-check.txt';
  if ((string)$ScanStageDir !== '' && @mkdir($probeFolder, 0700)) {
    list ($ProbeWasMade, $writeNotice) = writeFileWithoutFollowing($probePath, 'This file was made by HRProtect to learn whether a scanner is working. It holds nothing else.'.PHP_EOL, 0600);
    if ($ProbeWasMade) {
      // / A scanner is run from the filesystem root, which is where a scan runs it from.
      @chdir(DIRECTORY_SEPARATOR);
      list ($scanCompleted, $threatWasFound, $scanFindings, $scannerUsed, $scanVerdicts) = runVirusScan(array($probePath), $scannerName);
      if (is_array($ScanTally) && isset($ScanTally['ScannerRuns'])) $ScanTally['ScannerRuns']++;
      $ProbeVerdict = (is_array($scanVerdicts) && isset($scanVerdicts[$probePath]['Verdict'])) ? (string)$scanVerdicts[$probePath]['Verdict'] : '';
      if (in_array($ProbeVerdict, array('clean', 'suspicious', 'infected'), TRUE)) $ScannerCanJudge = TRUE; }
    list ($fileWasRemoved, $removalNotice) = removeFileWithoutFollowing($probePath);
    @rmdir($probeFolder); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scanCompleted, $threatWasFound, $fileWasRemoved, $probeFolder, $probePath, $writeNotice, $removalNotice, $scannerUsed, $scanFindings, $scanVerdicts, $scannerName);
  return array($ProbeWasMade, $ScannerCanJudge, $ProbeVerdict); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep count of the files a scanner left unfinished, & to set aside a scanner that is not working.
// / Accepts the name of the scanner, the verdict it just gave & whether it was handed one file, in that order.
// / Returns TRUE where the count was kept, & TRUE where the scanner may still be run, in that order.
// /
// / A scanner that leaves one file unfinished has said something of the file. One that leaves every file unfinished has said something of itself,
// / & a scan that went on asking it would run it on every set & on every file, & learn nothing from any of them.
// / So once a scanner has left $ScanBreakerLimit single files in a row unfinished, it is handed a file of this application's own by probeScanner().
// / Where it judges that file it is working & the files were the reason. It is asked again only after twice as many, so a tree no scanner finishes costs few questions.
// / Where it does not, it is set aside for the rest of this scan. It is not run again, a warning & an event say so,
// / & what the other scanners call clean from then on is counted as judged by fewer scanners than were asked for, & never as clean.
// / Where no scanner is left the scan stops with error 50006, rather than go on calling nothing clean one file at a time.
// / Only the file of this application's own can set a scanner aside. Nothing that is scanned can.
// / Where that file could not be made the scanner was asked nothing, so it is not set aside, a warning says so, & it is asked again after twice as many.
// / A scan that was asked to stop asks a scanner nothing more, & does not believe an answer given while it was being stopped,
// / because a signal to end reaches a scanner as well as the scan, & a scanner must not be set aside for a signal.
// / A count is kept by the name of a scanner. Where it is handed no name nothing is counted, a warning says so, & the first return value is FALSE.
function noteScannerHealth($scannerName, $scannerVerdict, $singleFile) {
  // / Set variables.
  global $ScanScannerHealth, $ScanScannersSetAside, $ScanScannerNames, $ScanBreakerLimit, $ScanStopReason, $ScanNotes, $ScanIdentifier, $EnableMemoryProtection;
  $HealthWasNoted = FALSE;
  $ScannerMayRun = TRUE;
  $probeWasMade = $scannerCanJudge = $scanIsStopping = $eventWasNoted = FALSE;
  $scannerKey = $probeVerdict = $asideReason = $asideSentence = '';
  $scannersLeft = array();
  $unfinishedCount = 0;
  if (!is_array($ScanScannerHealth)) $ScanScannerHealth = array();
  if (!is_array($ScanScannersSetAside)) $ScanScannersSetAside = array();
  // / A count is kept by the name of a scanner, so none can be kept for a scanner that has no name. That is said, & nothing is set aside for it.
  if (!is_string($scannerName) or $scannerName === '') warningEntry('The scan '.$ScanIdentifier.' was asked to keep count of a scanner that has no name. Nothing was counted, & no scanner was set aside for it.');
  else {
    $scannerKey = $scannerName;
    if (!isset($ScanScannerHealth[$scannerKey])) $ScanScannerHealth[$scannerKey] = array('Unfinished' => 0, 'ProbeAfter' => max(1, (int)$ScanBreakerLimit));
    if (isset($ScanScannersSetAside[$scannerKey])) $ScannerMayRun = FALSE;
    // / More than one file handed over at once says nothing of the scanner, because the set is halved until a file is alone.
    else if ($singleFile === TRUE && $scannerVerdict !== 'incomplete') $ScanScannerHealth[$scannerKey]['Unfinished'] = 0;
    else if ($singleFile === TRUE) {
      $ScanScannerHealth[$scannerKey]['Unfinished']++;
      $unfinishedCount = (int)$ScanScannerHealth[$scannerKey]['Unfinished'];
      // / A scan that was asked to stop asks a scanner nothing more, so that it stops without another run of one.
      if ($unfinishedCount >= (int)$ScanScannerHealth[$scannerKey]['ProbeAfter'] && !scanShouldStop()) {
        list ($probeWasMade, $scannerCanJudge, $probeVerdict) = probeScanner($scannerKey);
        // / A signal to end reaches a scanner as well as the scan. An answer given while the scan was being stopped is not believed,
        // / so no scanner is set aside for a signal. The scan stops, & the count is left as it stands.
        $scanIsStopping = scanShouldStop();
        if (!$scanIsStopping && (!$probeWasMade or $scannerCanJudge)) {
          if (!$probeWasMade) warningEntry('The '.$scannerKey.' scanner left '.$unfinishedCount.' file(s) in a row unfinished, & the scan '.$ScanIdentifier.' could not make the file it would have handed it to learn whether it is working. The scanner is still run.');
          $ScanScannerHealth[$scannerKey]['Unfinished'] = 0;
          $ScanScannerHealth[$scannerKey]['ProbeAfter'] = (int)$ScanScannerHealth[$scannerKey]['ProbeAfter'] * 2; }
        else if (!$scanIsStopping) {
          $ScannerMayRun = FALSE;
          $asideReason = 'It left '.$unfinishedCount.' file(s) in a row unfinished, & then could not judge a file of this application\'s own.';
          $ScanScannersSetAside[$scannerKey] = $asideReason;
          $scannersLeft = array_values(array_diff(array_map('strval', array_values((array)$ScanScannerNames)), array_map('strval', array_keys($ScanScannersSetAside))));
          if (count($scannersLeft) > 0) {
            $asideSentence = 'The '.$scannerKey.' scanner is not working & was set aside by a scan, which goes on without it.';
            warningEntry('The '.$scannerKey.' scanner is not working & was set aside by the scan '.$ScanIdentifier.', which goes on without it. '.$asideReason); }
          else {
            $asideSentence = 'The '.$scannerKey.' scanner is not working & no other was running, so the scan was stopped.';
            $ScanStopReason = 'The '.$scannerKey.' scanner is not working & no other was running, so the scan stopped. Nothing it had not judged was called clean.';
            errorEntry('The '.$scannerKey.' scanner is not working & no other was running, so the scan '.$ScanIdentifier.' was stopped! '.$asideReason, 50006, FALSE); }
          if (is_array($ScanNotes) && count($ScanNotes) < 50) $ScanNotes[] = 'The '.$scannerKey.' scanner was set aside. '.$asideReason;
          $eventWasNoted = noteEvent(array('Source' => 'scan', 'Kind' => 'scanner.setaside', 'Category' => 1, 'Severity' => (count($scannersLeft) > 0 ? 'medium' : 'high'), 'Summary' => $asideSentence.' '.$asideReason, 'Subject' => array('Scanner' => $scannerKey, 'ScanId' => (string)$ScanIdentifier), 'Detail' => array('Unfinished' => $unfinishedCount, 'ProbeVerdict' => $probeVerdict, 'ScannersLeft' => $scannersLeft))); } } }
    $HealthWasNoted = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $probeWasMade, $scannerCanJudge, $scanIsStopping, $eventWasNoted, $scannerKey, $probeVerdict, $asideReason, $asideSentence, $scannersLeft, $unfinishedCount, $scannerName, $scannerVerdict, $singleFile);
  return array($HealthWasNoted, $ScannerMayRun); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to have the scanners judge a set of staged files, & to narrow a set that is not clean down to the files that are not.
// / Accepts the staged files & the names of the scanners to run, in that order. Returns TRUE once every file in the set has been dealt with.
// /
// / The set is moved into a folder of its own, & each scanner is handed that folder whole. A set every scanner calls clean is clean,
// / & that is the whole cost of a clean set, which is one run of each scanner.
// / A set that is not clean is halved, & each half is judged the same way by the scanners that did not call it clean, until a half holds one file.
// / So the verdict a file is given is only ever the verdict a scanner reached when it was handed that file & nothing else.
// / Nothing a scanner prints is read to learn which file it meant, so a file can neither blame another nor hide behind one,
// / & what is done to a file rests on nothing its maker wrote.
// / Finding one file in a set costs about two runs for every halving, which is eighteen for a set of five hundred.
// / A scanner that returns no verdict for what it was handed is not working, so the scan stops rather than call anything clean.
// / A scanner that keeps leaving single files unfinished is asked by noteScannerHealth() whether it is working, & one that is not is set aside & not run again.
// / What is called clean after a scanner was set aside is counted as judged by fewer scanners than were asked for, & not as clean.
// / What a set held is taken away by the names this scan gave it, as soon as it has been judged.
function judgeStagedSet($stagedSet, $scannerNames) {
  // / Set variables.
  global $ScanStageDir, $ScanStageCount, $ScanTally, $ScanStopReason, $ScanSignalReceived, $ScanScannersSetAside, $EnableMemoryProtection;
  $SetWasJudged = $scanCompleted = $threatWasFound = $halfWasJudged = $findingWasRecorded = $pathWasRecorded = $progressWasNoted = $healthWasNoted = $scannerMayRun = FALSE;
  $setFolder = $handedPath = $scannerName = $scannerVerdict = $scannerUsed = $setVerdict = $movedFolder = $verdictLine = '';
  $heldSet = $flaggedScanners = $scannerVerdicts = $verdictLines = $scanFindings = $scanVerdicts = $stagedFile = $verdictRanks = array();
  $halfSize = 0;
  $verdictRanks = array('clean' => 0, 'incomplete' => 1, 'suspicious' => 2, 'infected' => 3);
  $setVerdict = 'clean';
  // / The set is gathered into a folder of its own, so a scanner is shown this set & nothing beside it.
  // / A file that cannot be moved there was not shown to any scanner, so it is recorded as unread rather than passed over.
  $ScanStageCount++;
  $setFolder = $ScanStageDir.DIRECTORY_SEPARATOR.'set-'.sprintf('%09d', $ScanStageCount);
  @mkdir($setFolder.DIRECTORY_SEPARATOR.'files', 0700, TRUE);
  foreach ($stagedSet as $stagedFile) {
    redeclare($movedFolder, $setFolder.DIRECTORY_SEPARATOR.'files'.DIRECTORY_SEPARATOR.basename((string)$stagedFile['Folder']));
    if (!@rename((string)$stagedFile['Folder'], $movedFolder)) {
      $pathWasRecorded = recordUnreadPath($stagedFile['Path'], 'It could not be handed to a scanner.');
      @unlink((string)$stagedFile['Staged']);
      @rmdir((string)$stagedFile['Folder']);
      continue; }
    $stagedFile['Staged'] = $movedFolder.DIRECTORY_SEPARATOR.basename((string)$stagedFile['Staged']);
    $stagedFile['Folder'] = $movedFolder;
    $heldSet[] = $stagedFile; }
  // / One file is handed over as a file, so a scanner sizes its limits to it. More than one is handed over as the folder.
  if (count($heldSet) === 1) $handedPath = (string)$heldSet[0]['Staged'];
  else $handedPath = $setFolder.DIRECTORY_SEPARATOR.'files';
  if (count($heldSet) > 0) foreach ($scannerNames as $scannerName) {
    if ($ScanStopReason !== '' or scanShouldStop()) break;
    // / A scanner this scan set aside is not run again.
    if (is_array($ScanScannersSetAside) && isset($ScanScannersSetAside[(string)$scannerName])) continue;
    $progressWasNoted = noteScanProgress();
    list ($scanCompleted, $threatWasFound, $scanFindings, $scannerUsed, $scanVerdicts) = runVirusScan(array($handedPath), $scannerName);
    $ScanTally['ScannerRuns']++;
    redeclare($scannerVerdict, (is_array($scanVerdicts) && isset($scanVerdicts[$handedPath]['Verdict'])) ? (string)$scanVerdicts[$handedPath]['Verdict'] : '');
    if (!isset($verdictRanks[$scannerVerdict])) {
      // / A terminal sends Ctrl+C to the scanner as well as to the scan, so a scanner that was running may have been ended & have nothing to say.
      // / That is the signal's doing & no fault of the scanner's. The scan stops for the signal, & error 50001 is not raised.
      if ((int)$ScanSignalReceived !== 0 && scanShouldStop()) break;
      $ScanStopReason = 'The '.$scannerName.' scanner returned no verdict, so the scan stopped. Nothing it had not judged was called clean.';
      errorEntry('The '.$scannerName.' scanner returned no verdict for what it was handed, so the scan was stopped!', 50001, FALSE);
      break; }
    // / What a scanner that was just set aside said of this file is no verdict, so the file is left to the scanners that are working.
    list ($healthWasNoted, $scannerMayRun) = noteScannerHealth($scannerName, $scannerVerdict, count($heldSet) === 1);
    if ($ScanStopReason !== '') break;
    // / Only a count that was kept can say that a scanner may not run.
    if ($healthWasNoted && !$scannerMayRun) continue;
    if ($scannerVerdict === 'clean') continue;
    $flaggedScanners[] = $scannerName;
    $scannerVerdicts[$scannerName] = $scannerVerdict;
    if ($verdictRanks[$scannerVerdict] > $verdictRanks[$setVerdict]) $setVerdict = $scannerVerdict;
    foreach ((array)$scanVerdicts[$handedPath]['Lines'] as $verdictLine) $verdictLines[] = $scannerName.': '.printableText($verdictLine, TRUE); }
  // / A scan that stopped here judged none of these, & they are counted as unread without each being named.
  if ($ScanStopReason !== '') $ScanTally['Incomplete'] = $ScanTally['Incomplete'] + count($heldSet);
  // / What every scanner that ran calls clean is clean only where every scanner that was asked for ran.
  else if ($setVerdict === 'clean' && is_array($ScanScannersSetAside) && count($ScanScannersSetAside) > 0) $ScanTally['Partial'] = $ScanTally['Partial'] + count($heldSet);
  else if ($setVerdict === 'clean') $ScanTally['Clean'] = $ScanTally['Clean'] + count($heldSet);
  else if (count($heldSet) === 1) $findingWasRecorded = recordScanFinding($heldSet[0], $setVerdict, $scannerVerdicts, $verdictLines);
  else {
    $halfSize = intdiv(count($heldSet) + 1, 2);
    $halfWasJudged = judgeStagedSet(array_slice($heldSet, 0, $halfSize), $flaggedScanners);
    $halfWasJudged = judgeStagedSet(array_slice($heldSet, $halfSize), $flaggedScanners); }
  // / A half that was judged took its files with it, so only what was judged here is still here to take away.
  foreach ($heldSet as $stagedFile) {
    @unlink((string)$stagedFile['Staged']);
    @rmdir((string)$stagedFile['Folder']); }
  @rmdir($setFolder.DIRECTORY_SEPARATOR.'files');
  @rmdir($setFolder);
  $SetWasJudged = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scanCompleted, $threatWasFound, $halfWasJudged, $findingWasRecorded, $pathWasRecorded, $progressWasNoted, $healthWasNoted, $scannerMayRun, $setFolder, $handedPath, $scannerName, $scannerVerdict, $scannerUsed, $setVerdict, $movedFolder, $verdictLine, $heldSet, $flaggedScanners, $scannerVerdicts, $verdictLines, $scanFindings, $scanVerdicts, $stagedFile, $verdictRanks, $halfSize, $stagedSet, $scannerNames);
  return $SetWasJudged; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to have the scanners judge every file read so far that none has judged yet.
// / Accepts the names of the scanners. Returns TRUE once the batch is empty.
// / The scanners are started from the filesystem root, so none inherits a folder somebody else owns as the folder it works in.
// / The walk enters its folder again afterwards, because this & the Quarantine pipeline both move the process about.
function judgeScanBatch($scannerNames) {
  // / Set variables.
  global $ScanBatch, $ScanBatchLoad, $Verbose, $EnableMemoryProtection;
  $BatchWasJudged = FALSE;
  $pendingSet = array();
  @chdir(DIRECTORY_SEPARATOR);
  $pendingSet = $ScanBatch;
  $ScanBatch = array();
  $ScanBatchLoad = 0;
  if (count($pendingSet) === 0) $BatchWasJudged = TRUE;
  else {
    if ($Verbose) logEntry('Handing '.count($pendingSet).' file(s) to '.implode(' & ', (array)$scannerNames).'.');
    $BatchWasJudged = judgeStagedSet($pendingSet, $scannerNames); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pendingSet, $scannerNames);
  return $BatchWasJudged; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to walk what is to be scanned, reading every file in it into a batch & having each batch judged.
// / Accepts the real path of a file or a folder & the names of the scanners, in that order. Returns TRUE where the walk reached its end.
// /
// / Root walks folders other accounts own, & an account that owns a folder can swap anything in it for a link at any moment.
// / So no folder is ever listed, & no file in one examined, by its whole path. Each folder is entered with the kernel's
// / enterFolderWithoutFollowing(), which walks to it from the filesystem root one name at a time & refuses a link, & everything in it is then reached by its own name.
// / The folders still to visit are kept as a list rather than by a function calling itself, so a tree nested ten thousand deep costs memory & not the stack.
// /
// / A link is counted & never followed. What it leads to is scanned where it lives, if that is inside what is being scanned.
// / A FIFO, a socket & a device are counted & never opened.
// / A folder on another filesystem is something mounted. It is named & not entered, & is scanned by naming it, so a scan never wanders
// / into a network share, a filesystem the kernel fills, or one another account mounted.
// / This application's own quarantine, scan folder, reports & event record are never entered. Each is known by what it is & not by its name, so no path leads into one.
// / A report & an event each hold names somebody else chose. A scanner that knew one of those names would have the scan quarantine its own record.
// / A batch is judged once it holds --Scan Batch Files-- files or --Scan Batch Size-- bytes, & the last one when the walk ends.
function walkScanTarget($targetPath, $scannerNames) {
  // / Set variables.
  global $ScanTally, $ScanNotes, $ScanStopReason, $ScanBatch, $ScanBatchLoad, $ScanBatchFiles, $ScanBatchSize, $QuarantineLoc, $ScanWorkLoc, $ReportLoc, $EventLoc, $EnableMemoryProtection;
  $WalkCompleted = $folderWasEntered = $fileWasStaged = $batchWasJudged = $pathWasRecorded = $progressWasNoted = FALSE;
  $pendingFolders = $folderEntries = $entryStatus = $hereStatus = $againStatus = $ownFolders = $targetStatus = $ownStatus = array();
  $currentFolder = $folderEntry = $entryPath = $entryNotice = $stageNotice = $singleName = $ownFolder = '';
  $rootDevice = -1;
  $entryType = 0;
  clearstatcache(TRUE);
  $targetStatus = @lstat((string)$targetPath);
  foreach (array($QuarantineLoc, $ScanWorkLoc, $ReportLoc, $EventLoc) as $ownFolder) {
    $ownStatus = @lstat((string)$ownFolder);
    if (is_array($ownStatus)) $ownFolders[] = $ownStatus['dev'].':'.$ownStatus['ino']; }
  if (is_array($targetStatus) && ((int)$targetStatus['mode'] & 0170000) === 0040000) {
    $pendingFolders[] = (string)$targetPath;
    $rootDevice = $targetStatus['dev']; }
  else if (is_array($targetStatus)) {
    // / One file is scanned from the folder it is in, & nothing else in that folder is read.
    $pendingFolders[] = dirname((string)$targetPath);
    $singleName = basename((string)$targetPath); }
  while (count($pendingFolders) > 0 && $ScanStopReason === '') {
    $currentFolder = (string)array_pop($pendingFolders);
    list ($folderWasEntered, $entryNotice) = enterFolderWithoutFollowing($currentFolder);
    clearstatcache(TRUE);
    $hereStatus = $folderWasEntered ? @stat('.') : FALSE;
    if (!is_array($hereStatus)) {
      $pathWasRecorded = recordUnreadPath($currentFolder, 'The folder could not be entered. '.printableText($entryNotice, TRUE));
      continue; }
    if (in_array($hereStatus['dev'].':'.$hereStatus['ino'], $ownFolders, TRUE)) {
      if (count($ScanNotes) < 50) $ScanNotes[] = printableText($currentFolder, TRUE).' is one of this application\'s own folders, so it was not scanned.';
      continue; }
    if ($singleName === '' && $hereStatus['dev'] !== $rootDevice) {
      $ScanTally['Elsewhere']++;
      continue; }
    $folderEntries = ($singleName !== '') ? array($singleName) : @scandir('.');
    if (!is_array($folderEntries)) {
      $pathWasRecorded = recordUnreadPath($currentFolder, 'The folder could not be listed.');
      continue; }
    if ($singleName === '') $ScanTally['Folders']++;
    foreach ($folderEntries as $folderEntry) {
      if ($folderEntry === '.' or $folderEntry === '..') continue;
      if ($ScanStopReason !== '' or scanShouldStop()) break;
      $progressWasNoted = noteScanProgress();
      redeclare($entryPath, rtrim($currentFolder, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$folderEntry);
      clearstatcache(TRUE);
      $entryStatus = @lstat($folderEntry);
      // / A name that is gone by the time it is looked at was removed while the folder was read, & there is nothing to say about it.
      // / The one file an operator named is different. It was a plain file when the path was resolved, so anything else now is said.
      if ($singleName !== '' && (!is_array($entryStatus) or ((int)$entryStatus['mode'] & 0170000) !== 0100000)) $pathWasRecorded = recordUnreadPath($entryPath, 'It is not a plain file any more, so it was not read.');
      if (!is_array($entryStatus) or ($singleName !== '' && ((int)$entryStatus['mode'] & 0170000) !== 0100000)) continue;
      $entryType = ((int)$entryStatus['mode'] & 0170000);
      if ($entryType === 0120000) $ScanTally['Links']++;
      else if ($entryType === 0040000 && $entryStatus['dev'] === $hereStatus['dev']) $pendingFolders[] = $entryPath;
      else if ($entryType === 0040000) {
        $ScanTally['Elsewhere']++;
        if (count($ScanNotes) < 50) $ScanNotes[] = printableText($entryPath, TRUE).' is another filesystem, so it was not entered. Scan it by naming it.'; }
      else if ($entryType !== 0100000) $ScanTally['Special']++;
      else {
        list ($fileWasStaged, $stageNotice) = stageFileForScan($folderEntry, $entryStatus, $entryPath);
        if (!$fileWasStaged) $pathWasRecorded = recordUnreadPath($entryPath, $stageNotice);
        if (count($ScanBatch) < max(1, (int)$ScanBatchFiles) && $ScanBatchLoad < max(1, (int)$ScanBatchSize)) continue;
        $batchWasJudged = judgeScanBatch($scannerNames);
        // / Judging moves the process about, so the folder is entered again, & it must be the folder it was.
        list ($folderWasEntered, $entryNotice) = enterFolderWithoutFollowing($currentFolder);
        clearstatcache(TRUE);
        $againStatus = $folderWasEntered ? @stat('.') : FALSE;
        if (is_array($againStatus) && $againStatus['dev'] === $hereStatus['dev'] && $againStatus['ino'] === $hereStatus['ino']) continue;
        $pathWasRecorded = recordUnreadPath($currentFolder, 'The folder changed while it was being scanned, so the rest of it was not read.');
        break; } } }
  $batchWasJudged = judgeScanBatch($scannerNames);
  $WalkCompleted = ($ScanStopReason === '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderWasEntered, $fileWasStaged, $batchWasJudged, $pathWasRecorded, $progressWasNoted, $pendingFolders, $folderEntries, $entryStatus, $hereStatus, $againStatus, $ownFolders, $targetStatus, $ownStatus, $currentFolder, $folderEntry, $entryPath, $entryNotice, $stageNotice, $singleName, $ownFolder, $rootDevice, $entryType, $targetPath, $scannerNames);
  return $WalkCompleted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide the exit status of a scan from what it counted.
// / Accepts the tally of the scan & whether its walk reached the end, in that order. Returns 1, 0 or 3.
// /
// / 1 where anything infected or suspicious was found, whatever else is so.
// / 0 where nothing was found, the walk reached its end, & every file that was read was judged clean by every scanner that was asked for.
// / 3 otherwise: a file was not read in full, a file was judged by fewer scanners than were asked for, or the walk did not reach its end.
// / A tally that cannot be read is 3 as well, because a scan that cannot say what it did has not shown that anything is clean. A warning says so.
// / It is a function of its own so that each part of the rule can be proven with a tally made for it.
function scanExitStatus($scanTally, $walkCompleted) {
  // / Set variables.
  global $ScanIdentifier, $EnableMemoryProtection;
  $ExitStatus = 3;
  $tallyIsWhole = FALSE;
  $tallyKey = '';
  $tallyIsWhole = is_array($scanTally);
  foreach (array('Infected', 'Suspicious', 'Incomplete', 'Partial') as $tallyKey) if (!$tallyIsWhole or !isset($scanTally[$tallyKey]) or !is_int($scanTally[$tallyKey]) or $scanTally[$tallyKey] < 0) $tallyIsWhole = FALSE;
  if (!$tallyIsWhole) {
    $ExitStatus = 3;
    warningEntry('What the scan '.$ScanIdentifier.' counted could not be read, so it ends with status 3 whatever it found.'); }
  else if ($scanTally['Infected'] + $scanTally['Suspicious'] > 0) $ExitStatus = 1;
  else if ($scanTally['Incomplete'] > 0 or $scanTally['Partial'] > 0 or $walkCompleted !== TRUE) $ExitStatus = 3;
  else $ExitStatus = 0;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $tallyIsWhole, $tallyKey, $scanTally, $walkCompleted);
  return $ExitStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to get the folders a scan works in ready, & to make sure no other scan is using them.
// / Accepts nothing. Returns whether a scan may start, the handle that keeps other scans out, the reason it may not & whether that reason is that the lock is held, in that order.
// / A lock that is held is not a fault, so the caller warns of it, & raises an error for anything else.
// / A scan holds the lock, & from v0.0.5 so does --app-coverage --probe while it hands the scanners a file, which probeCoverageRows() does through this function.
// / The quarantine, the reports & the scan folder must each be root's alone, which claimPrivateFolder() decides.
// / One scan runs at a time, because every scan stages files in the same folder. A lock on a file in the scan folder says so,
// / & the kernel releases it when the process ends however it ends, so a scan that was killed locks nothing.
// / What an earlier scan left behind is removed by the kernel's removeTreeWithoutFollowing(), under the lock, & only in the scan folder.
// / So is a request to stop that nothing obeyed, & a job no worker can still take.
// / A job is taken within $ScanStartWait seconds of being written or is withdrawn by whoever wrote it. One twice that old was left by a command that was killed.
// / A newer job is left for its own worker, which is refused by the lock & says so in its log.
// / $ScanStageDir is where files are staged, & $ScanScratchDir is where a scanner writes, which the contract maps to ScannerScratchFolder.
function prepareScanFolders() {
  // / Set variables.
  global $QuarantineLoc, $ReportLoc, $ScanWorkLoc, $ScanStageDir, $ScanScratchDir, $ScanStopFile, $ScanStartWait, $DirSep, $EnableMemoryProtection;
  $ScanMayStart = $AnotherScanRuns = $folderIsPrivate = $lockWasCreated = $treeWasRemoved = $fileWasRemoved = FALSE;
  $LockHandle = FALSE;
  $PrepareNotice = $folderNotice = $lockNotice = $removalNotice = $ownFolder = $workFolder = $staleJob = '';
  $staleJobs = $jobStatus = array();
  foreach (array($QuarantineLoc, $ReportLoc, $ScanWorkLoc) as $ownFolder) {
    list ($folderIsPrivate, $folderNotice) = claimPrivateFolder($ownFolder);
    if (!$folderIsPrivate && $PrepareNotice === '') $PrepareNotice = $folderNotice; }
  if ($PrepareNotice === '') list ($LockHandle, $lockWasCreated, $lockNotice) = openFileWithoutFollowing($ScanWorkLoc.$DirSep.'scan.lock', 0600);
  if ($PrepareNotice === '' && !is_resource($LockHandle)) $PrepareNotice = 'The lock that keeps two scans apart could not be opened. '.$lockNotice;
  if ($PrepareNotice === '' && !@flock($LockHandle, LOCK_EX | LOCK_NB)) {
    $AnotherScanRuns = TRUE;
    $PrepareNotice = 'Another scan is running, or  --app-coverage --probe  is, & one of them runs at a time.'; }
  if ($PrepareNotice === '') {
    // / A request to stop that an earlier scan left belongs to no scan now, & neither does a job nobody can still take. Each is removed under the lock.
    list ($fileWasRemoved, $removalNotice) = removeFileWithoutFollowing($ScanStopFile);
    $staleJobs = glob($ScanWorkLoc.$DirSep.'job-*.json');
    if (is_array($staleJobs)) foreach ($staleJobs as $staleJob) {
      clearstatcache(TRUE, (string)$staleJob);
      $jobStatus = @lstat((string)$staleJob);
      if (is_array($jobStatus) && time() - (int)$jobStatus['mtime'] > 2 * max(1, (int)$ScanStartWait)) list ($fileWasRemoved, $removalNotice) = removeFileWithoutFollowing((string)$staleJob); }
    $ScanStageDir = $ScanWorkLoc.$DirSep.'Stage';
    $ScanScratchDir = $ScanWorkLoc.$DirSep.'Scratch';
    foreach (array($ScanStageDir, $ScanScratchDir) as $workFolder) {
      list ($treeWasRemoved, $removalNotice) = removeTreeWithoutFollowing($workFolder);
      if (!$treeWasRemoved or !@mkdir($workFolder, 0700)) $PrepareNotice = 'The scan folder at '.$workFolder.' could not be made ready. '.$removalNotice; } }
  $ScanMayStart = ($PrepareNotice === '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LockHandle is not purged, because it is a return value & the lock lasts as long as it is open.
  purgeSensitiveMemory($EnableMemoryProtection, $folderIsPrivate, $lockWasCreated, $treeWasRemoved, $fileWasRemoved, $folderNotice, $lockNotice, $removalNotice, $ownFolder, $workFolder, $staleJob, $staleJobs, $jobStatus);
  return array($ScanMayStart, $LockHandle, $PrepareNotice, $AnotherScanRuns); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write the report of a scan into the Reports folder.
// / Accepts the path that was scanned, the scanners that ran, when the scan started & the exit status it earned, in that order.
// / Returns whether a report was written & its path, in that order.
// / A report is one JSON document, so another program can read it. It is written by the kernel's writeFileWithoutFollowing(), 0600, in a folder only root can open,
// / because it names files on this server.
// / The name of a file may hold bytes JSON cannot, so every path is written twice: as Path, with every control character replaced, for a person,
// / & as PathEncoded, byte for byte in base64, for a program.
function writeScanReport($targetPath, $scannerNames, $startedAt, $exitStatus) {
  // / Set variables.
  global $ScanTally, $ScanFindings, $ScanNotes, $ScanStopReason, $ScanIdentifier, $ScanIsDetached, $ScanScannersSetAside, $ScanCoverage, $ReportLoc, $EngineApplicationVersion, $DirSep, $EnableMemoryProtection;
  $ReportWasWritten = FALSE;
  $ReportPath = $reportText = $writeNotice = '';
  $scanReport = $reportFindings = $scanFinding = array();
  foreach ($ScanFindings as $scanFinding) $reportFindings[] = array('Path' => printableText($scanFinding['Path'], TRUE), 'PathEncoded' => base64_encode((string)$scanFinding['Path']), 'Verdict' => $scanFinding['Verdict'], 'Scanners' => $scanFinding['Scanners'], 'Lines' => $scanFinding['Lines'], 'Outcome' => $scanFinding['Outcome'], 'QuarantineId' => $scanFinding['QuarantineId'], 'Notice' => printableText($scanFinding['Notice'], TRUE));
  $scanReport = array(
    'Application' => 'HRProtect',
    'Version' => (string)$EngineApplicationVersion,
    'Id' => (string)$ScanIdentifier,
    'Detached' => (bool)$ScanIsDetached,
    'Target' => printableText($targetPath, TRUE),
    'TargetEncoded' => base64_encode((string)$targetPath),
    'Scanners' => array_values((array)$scannerNames),
    'SetAside' => (object)(array)$ScanScannersSetAside,
    'Coverage' => (array)$ScanCoverage,
    'StartedAt' => (int)$startedAt,
    'FinishedAt' => time(),
    'ExitStatus' => (int)$exitStatus,
    'StopReason' => (string)$ScanStopReason,
    'Tally' => $ScanTally,
    'Findings' => $reportFindings,
    'Notes' => $ScanNotes);
  $reportText = (string)json_encode($scanReport, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
  // / A report is named for its scan, so --app-scan-status & the log name the same one.
  $ReportPath = $ReportLoc.$DirSep.'Scan-'.(scanIdentifierIsValid($ScanIdentifier) ? $ScanIdentifier : date('Ymd-His', (int)$startedAt).'-'.bin2hex(random_bytes(6))).'.json';
  if ($reportText !== '') list ($ReportWasWritten, $writeNotice) = writeFileWithoutFollowing($ReportPath, $reportText.PHP_EOL, 0600);
  if (!$ReportWasWritten) {
    errorEntry('The report of a scan could not be written to '.$ReportPath.'! '.$writeNotice, 50003, FALSE);
    $ReportPath = ''; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $reportText, $writeNotice, $scanReport, $reportFindings, $scanFinding, $targetPath, $scannerNames, $startedAt, $exitStatus);
  return array($ReportWasWritten, $ReportPath); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to print what a scan found, once it has ended.
// / Accepts the path of the report that was written, which may be empty. Returns TRUE once it is printed.
// / Every file that was not clean is printed with what each scanner said of it & what was done, then the count of everything the scan met.
// / Every path & every line a scanner wrote has already been through the kernel's printableText(), so nothing a file's maker wrote reaches the terminal as it was written.
function printScanSummary($reportPath) {
  // / Set variables.
  global $ScanTally, $ScanFindings, $ScanNotes, $ScanStopReason, $Lol, $EnableMemoryProtection;
  $SummaryWasPrinted = FALSE;
  $scanFinding = $summaryRows = array();
  $findingLine = $scanNote = $rowLabel = $rowText = '';
  if (count($ScanFindings) > 0) print($Lol.'Findings'.$Lol);
  foreach ($ScanFindings as $scanFinding) {
    print('  '.str_pad(ucfirst((string)$scanFinding['Verdict']), 12).printableText($scanFinding['Path'], TRUE).$Lol);
    foreach ((array)$scanFinding['Lines'] as $findingLine) print('  '.str_repeat(' ', 12).printableText($findingLine, TRUE).$Lol);
    if ($scanFinding['Outcome'] === 'quarantined') print('  '.str_repeat(' ', 12).rtrim('Quarantined as '.$scanFinding['QuarantineId'].'. '.printableText($scanFinding['Notice'], TRUE)).$Lol);
    else if ($scanFinding['Outcome'] === 'left') print('  '.str_repeat(' ', 12).rtrim('It is still there, because it could not be quarantined. '.printableText($scanFinding['Notice'], TRUE)).$Lol);
    else if ($scanFinding['Notice'] !== '') print('  '.str_repeat(' ', 12).printableText($scanFinding['Notice'], TRUE).$Lol);
    else if ($scanFinding['Verdict'] !== 'incomplete') print('  '.str_repeat(' ', 12).'Left where it is, as config.php says.'.$Lol); }
  $summaryRows = array(
    'Files read' => (string)$ScanTally['Read'],
    'Clean' => (string)$ScanTally['Clean'],
    'Judged by fewer scanners' => (string)$ScanTally['Partial'],
    'Infected' => (string)$ScanTally['Infected'],
    'Suspicious' => (string)$ScanTally['Suspicious'],
    'Quarantined' => (string)$ScanTally['Quarantined'],
    'Not read in full' => (string)$ScanTally['Incomplete'],
    'Folders read' => (string)$ScanTally['Folders'],
    'Links passed over' => (string)$ScanTally['Links'],
    'Other things passed over' => (string)$ScanTally['Special'],
    'Filesystems not entered' => (string)$ScanTally['Elsewhere'],
    'Scanner runs' => (string)$ScanTally['ScannerRuns']);
  print($Lol.'Summary'.$Lol);
  foreach ($summaryRows as $rowLabel => $rowText) print('  '.str_pad((string)$rowLabel, 28).$rowText.$Lol);
  if (count($ScanNotes) > 0) print($Lol.'Notes'.$Lol);
  foreach ($ScanNotes as $scanNote) print('  '.$scanNote.$Lol);
  if ($ScanStopReason !== '') print($Lol.$ScanStopReason.$Lol);
  if ((string)$reportPath !== '') print($Lol.'The report is at '.$reportPath.$Lol);
  print($Lol);
  $SummaryWasPrinted = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scanFinding, $summaryRows, $findingLine, $scanNote, $rowLabel, $rowText, $reportPath);
  return $SummaryWasPrinted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say where a pipeline the Engine did not keep stands, by reading its version again.
// / Accepts the folder of the pipeline & the version the contract accepts it at, in that order.
// / Returns its state, the version it reports & why it stands there, in that order.
// / The Engine keeps the pipelines it verified in $Pipelines, & says why it refused another only in the log.
// / So the version is read here, by the kernel's readComponentVersion(), which executes nothing, to tell a pipeline that is not installed from one that was refused.
// / One that reports the version the contract accepts was refused for what it declares, & the log is where that is said.
// / pipelineCoverageRow() hands this no name that is not one a pipeline folder may have, so a path is made of the name here.
// / The name may still be long, so it is shown as printableText() shows any text, cut where that cuts it.
function unkeptPipelineStanding($pipelineFolderName, $acceptedVersion) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PipelineState = 'refused';
  $PipelineVersion = $PipelineNote = '';
  $reportedVersion = $cleanReported = $cleanAccepted = '';
  // / The Engine compares a version with the spaces around it & the v before it taken off, so both are taken off here before the two are compared.
  $cleanAccepted = ltrim(trim(is_string($acceptedVersion) ? $acceptedVersion : ''), 'vV');
  $reportedVersion = (string)readComponentVersion('Pipelines'.DIRECTORY_SEPARATOR.$pipelineFolderName.DIRECTORY_SEPARATOR.'pipelineConfig.php', 'PipelineVersion');
  $cleanReported = ltrim(trim($reportedVersion), 'vV');
  if ($reportedVersion === 'not installed') {
    $PipelineState = 'detached';
    $PipelineNote = 'Resources/Pipelines/'.printableText($pipelineFolderName, TRUE).'/pipelineConfig.php is not installed.'; }
  else if ($reportedVersion === 'no version' or $cleanReported === '') $PipelineNote = 'It reports no version.';
  else {
    $PipelineVersion = printableText($cleanReported, TRUE);
    $PipelineNote = ($cleanReported !== $cleanAccepted) ? 'It reports v'.$PipelineVersion.' & the contract accepts v'.printableText($cleanAccepted, TRUE).'.' : 'It is the version the contract accepts, & the Engine refused what it declares. The log says why.'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $reportedVersion, $cleanReported, $cleanAccepted, $pipelineFolderName, $acceptedVersion);
  return array($PipelineState, $PipelineVersion, $PipelineNote); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say where a pipeline the Engine kept stands, from what it declares, what config.php asks of it & whether its tools are installed.
// / Accepts the folder of the pipeline. Returns whether the Engine kept it, its kind, its state, its version & why it stands there, in that order.
// / A pipeline the Engine verified as it started is in $Pipelines, with what it declares. One that is not there was not kept,
// / which the first return value says, & unkeptPipelineStanding() is then what says where it stands.
// / Its tools are looked for by the Engine's pipelineToolsAreInstalled(), which starts none of them, so a tool that is installed & too old is believed here.
// / A scanner is switched on where it is the default scanner, or where the default is every scanner. One that is not is off, whether or not its tools are
// / installed, because nothing asks for it as config.php stands. So is one whose scanner another pipeline provides, because the Engine runs the first that does.
// / The quarantine is switched on where config.php sends a verdict to it. It is known by the name of its folder, as recordScanFinding() loads it.
// / Any other pipeline is ready where its tools are installed, because this application knows no switch for it.
// / A part that is switched on without its tools is unable. Nothing a pipeline declares is trusted to be whole or fit to print.
function keptPipelineStanding($pipelineFolderName) {
  // / Set variables.
  global $Pipelines, $DefaultVirusScanner, $InfectedFileAction, $SuspiciousFileAction, $EnableMemoryProtection;
  $PipelineIsKept = $toolsAreInstalled = FALSE;
  $PipelineKind = 'pipeline';
  $PipelineState = 'refused';
  $PipelineVersion = $PipelineNote = '';
  $pipelineRecord = $unmetRequirements = $quarantinedVerdicts = $verdictActions = array();
  $familyName = $providerFolder = $defaultScanner = $missingTools = $missingSentence = $verdictName = $verdictAction = '';
  $PipelineIsKept = (is_array($Pipelines) && isset($Pipelines[$pipelineFolderName]) && is_array($Pipelines[$pipelineFolderName]));
  if ($PipelineIsKept) {
    $PipelineState = 'ready';
    $pipelineRecord = $Pipelines[$pipelineFolderName];
    if (isset($pipelineRecord['Kind']) && is_string($pipelineRecord['Kind']) && $pipelineRecord['Kind'] !== '') $PipelineKind = printableText($pipelineRecord['Kind'], TRUE);
    if (isset($pipelineRecord['Version']) && is_string($pipelineRecord['Version'])) $PipelineVersion = printableText($pipelineRecord['Version'], TRUE);
    list ($toolsAreInstalled, $unmetRequirements) = pipelineToolsAreInstalled($pipelineFolderName);
    $missingTools = printableText(implode(' & ', array_map('strval', (array)$unmetRequirements)), TRUE);
    $missingSentence = ($missingTools === '') ? 'A tool it cannot run without is not on this server.' : 'It cannot run without '.$missingTools.', which this server does not have.';
    $familyName = (isset($pipelineRecord['Family']) && is_string($pipelineRecord['Family'])) ? strtolower($pipelineRecord['Family']) : '';
    if ($PipelineKind === 'scanner') $providerFolder = (string)scannerPipelineFolder($familyName);
    $defaultScanner = strtolower(trim((string)$DefaultVirusScanner));
    $verdictActions = array('infected' => $InfectedFileAction, 'suspicious' => $SuspiciousFileAction);
    foreach ($verdictActions as $verdictName => $verdictAction) if (is_string($verdictAction) && strtolower(trim($verdictAction)) === 'quarantine') $quarantinedVerdicts[] = $verdictName;
    if ($PipelineKind === 'scanner' && $providerFolder !== $pipelineFolderName) {
      $PipelineState = 'off';
      $PipelineNote = 'Another pipeline provides the '.printableText($familyName, TRUE).' scanner & the Engine runs that one, so no scan runs this one.'; }
    else if ($PipelineKind === 'scanner' && $defaultScanner !== 'all' && $defaultScanner !== $familyName) {
      $PipelineState = 'off';
      $PipelineNote = 'It is not the default scanner, so a scan runs it only where it is named, or with all.'.($toolsAreInstalled === TRUE ? '' : ' '.$missingSentence); }
    else if ($pipelineFolderName === 'Quarantine' && count($quarantinedVerdicts) === 0) {
      $PipelineState = 'off';
      $PipelineNote = 'config.php says every file a scan finds is reported & left where it is.'; }
    else if ($toolsAreInstalled !== TRUE) {
      $PipelineState = 'unable';
      $PipelineNote = $missingSentence.' Run  --setup --check-depends .'; }
    else if ($PipelineKind === 'scanner') $PipelineNote = ($defaultScanner === 'all') ? 'Every scanner is the default, so a scan runs it.' : 'It is the default scanner.';
    else if ($pipelineFolderName === 'Quarantine') $PipelineNote = 'A file a scan finds '.implode(' or ', $quarantinedVerdicts).' is quarantined.'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineRecord, $unmetRequirements, $quarantinedVerdicts, $verdictActions, $familyName, $providerFolder, $defaultScanner, $missingTools, $missingSentence, $verdictName, $verdictAction, $toolsAreInstalled, $pipelineFolderName);
  return array($PipelineIsKept, $PipelineKind, $PipelineState, $PipelineVersion, $PipelineNote); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say where one pipeline the contract accepts stands, without running anything.
// / Accepts the folder of the pipeline & the version the contract accepts it at, in that order. Returns its row, which gatherCoverage() describes.
// / keptPipelineStanding() says where a pipeline the Engine kept stands, & says first whether the Engine kept it.
// / One it did not keep is asked of unkeptPipelineStanding(), which says whether it is not installed or was refused.
// / The Engine said why it did not keep it as it started, in the log, so nothing more is logged of it here.
// / The Engine looks for every pipeline the contract accepts, whatever config.php says. So one that is not installed is detached even where nothing asks for it.
// / A name that is not one a pipeline folder may have is refused before a path is made of it, & before anything is looked up by it.
// / The Engine refuses the same names in the contract. gatherCoverage() makes sure the Pipeline Core is loaded before it asks for a row.
function pipelineCoverageRow($pipelineFolderName, $acceptedVersion) {
  // / Set variables.
  global $PartCategories, $EnableMemoryProtection;
  $CoverageRow = array('Part' => '', 'Kind' => 'pipeline', 'Category' => 0, 'State' => 'refused', 'Version' => '', 'Note' => 'Its name is not one a pipeline may have.');
  $partName = '';
  $nameIsAllowed = $pipelineIsKept = FALSE;
  $partName = is_string($pipelineFolderName) ? $pipelineFolderName : '';
  $nameIsAllowed = (preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/D', $partName) === 1);
  $CoverageRow['Part'] = printableText($partName, TRUE);
  if (is_array($PartCategories) && isset($PartCategories[$partName])) $CoverageRow['Category'] = (int)$PartCategories[$partName];
  if ($nameIsAllowed) {
    list ($pipelineIsKept, $CoverageRow['Kind'], $CoverageRow['State'], $CoverageRow['Version'], $CoverageRow['Note']) = keptPipelineStanding($partName);
    if ($pipelineIsKept !== TRUE) list ($CoverageRow['State'], $CoverageRow['Version'], $CoverageRow['Note']) = unkeptPipelineStanding($partName, $acceptedVersion); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CoverageRow is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $partName, $nameIsAllowed, $pipelineIsKept, $pipelineFolderName, $acceptedVersion);
  return $CoverageRow; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say where the Event Core stands, as a part of this application.
// / Accepts nothing. Returns its row, which gatherCoverage() describes.
// / The core is asked through loadEventCore(), as every command that keeps or reads an event asks it, so what is said here is what such a command finds.
// / That loads the core where it is ready, & makes sure the folder the record is kept in is root's alone. A core that is ready with a folder that is not is unable.
// / The core is not looked for where the record is switched off, so it is off whether or not it is installed.
// / The version is the one eventCoreStanding() read, without executing anything.
// / A core that is not ready, & is not off, detached or refused, is unable, because a part that cannot say where it stands is not watching.
function eventCoreCoverageRow() {
  // / Set variables.
  global $PartCategories, $EnableMemoryProtection;
  $CoverageRow = array('Part' => 'Event Core', 'Kind' => 'core', 'Category' => 0, 'State' => 'unable', 'Version' => '', 'Note' => '');
  $coreIsReady = FALSE;
  $standingState = $coreVersion = $standingNotice = $coreState = $coreNotice = '';
  if (is_array($PartCategories) && isset($PartCategories['Event Core'])) $CoverageRow['Category'] = (int)$PartCategories['Event Core'];
  list ($standingState, $coreVersion, $standingNotice) = eventCoreStanding();
  list ($coreIsReady, $coreState, $coreNotice) = loadEventCore();
  if (is_string($coreVersion) && $coreVersion !== 'not installed' && $coreVersion !== 'no version') $CoverageRow['Version'] = printableText($coreVersion, TRUE);
  if ($coreIsReady === TRUE) {
    $CoverageRow['State'] = 'ready';
    $CoverageRow['Note'] = 'What is done & found is recorded.'; }
  else {
    if (in_array($coreState, array('off', 'detached', 'refused'), TRUE)) $CoverageRow['State'] = $coreState;
    $CoverageRow['Note'] = printableText((string)$coreNotice, TRUE); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CoverageRow is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $coreIsReady, $standingState, $coreVersion, $standingNotice, $coreState, $coreNotice);
  return $CoverageRow; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read --Scheduled Scan Paths-- from config.php, as the paths a scan on a schedule is to read, from v0.0.7.
// / Accepts nothing. Returns whether the setting is text, the paths that are fit to be scanned & what is said of each entry that is not, in that order.
// / The setting is text with a comma between two paths, so that a configuration that is merged or repaired carries it as it carries any other text.
// / A path that holds a comma therefore cannot be named, & the folder that holds it can.
// / A path is text an administrator wrote, so each is held to what a path may be by the kernel's sanitizePath(), whole or not at all.
// / One that is not absolute is refused with it, because a command a timer runs has no working folder anybody chose.
// / The spaces around a path & the slashes that end it are taken away first, & an entry that is then empty is nothing.
// / Sixteen are read at most, & a path that is written twice is scanned once.
// / Nothing is logged here, because a scan & --app-coverage both ask, & only a run of the schedule should warn of an entry it left out.
function scheduledScanPaths() {
  // / Set variables.
  global $ScheduledScanPaths, $EnableMemoryProtection;
  $PathsWereRead = $pathIsSanitized = FALSE;
  $ScanPaths = $PathNotices = $configuredEntries = array();
  $configuredEntry = $trimmedEntry = $cleanPath = '';
  $entriesLookedAt = 0;
  if (isset($ScheduledScanPaths) && is_string($ScheduledScanPaths)) {
    $PathsWereRead = TRUE;
    $configuredEntries = explode(',', $ScheduledScanPaths);
    foreach ($configuredEntries as $configuredEntry) {
      redeclare($trimmedEntry, rtrim(trim((string)$configuredEntry), DIRECTORY_SEPARATOR));
      // / A path keeps no slash at its end, & the root of the filesystem is the one path that is nothing but a slash.
      if ($trimmedEntry === '' && trim((string)$configuredEntry) !== '') redeclare($trimmedEntry, DIRECTORY_SEPARATOR);
      if ($trimmedEntry === '') continue;
      if ($entriesLookedAt >= 16) {
        $PathNotices[] = 'Sixteen paths are read from --Scheduled Scan Paths-- at most, so every one after the sixteenth was left out.';
        break; }
      $entriesLookedAt++;
      list ($cleanPath, $pathIsSanitized) = sanitizePath($trimmedEntry, TRUE);
      if (!$pathIsSanitized or $cleanPath === '') $PathNotices[] = 'An entry of --Scheduled Scan Paths-- was left out, because it is not an absolute path a scan could be given: '.printableText($trimmedEntry, TRUE);
      else if (!in_array($cleanPath, $ScanPaths, TRUE)) $ScanPaths[] = $cleanPath; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ScanPaths & $PathNotices are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $pathIsSanitized, $configuredEntries, $configuredEntry, $trimmedEntry, $cleanPath, $entriesLookedAt);
  return array($PathsWereRead, $ScanPaths, $PathNotices); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write down how a scan on a schedule went, from v0.0.7.
// / Accepts when it began, the exit status it ended with, how many paths it was asked to scan & how many it scanned, in that order.
// / Returns whether it was written & the reason it was not, in that order.
// / It is one small file, schedule.state, in the scan folder, which only root can open. --app-coverage reads it to say when a scan last ran on a schedule.
// / It names no file, because the event of the run & the report of each scan do.
// / The kernel writes it whole or not at all, & only where the scan folder is root's alone.
function saveScheduleRecord($startedAt, $exitStatus, $pathsAsked, $pathsScanned) {
  // / Set variables.
  global $ScanWorkLoc, $ScheduleStateFile, $EnableMemoryProtection;
  $RecordWasSaved = $folderIsPrivate = FALSE;
  $SaveNotice = $recordText = '';
  list ($folderIsPrivate, $SaveNotice) = claimPrivateFolder($ScanWorkLoc);
  if ($folderIsPrivate) {
    $recordText = (string)json_encode(array('Record' => 1, 'StartedAt' => (int)$startedAt, 'EndedAt' => time(), 'ExitStatus' => (int)$exitStatus, 'PathsAsked' => (int)$pathsAsked, 'PathsScanned' => (int)$pathsScanned));
    if ($recordText === '') $SaveNotice = 'How the scan on a schedule went could not be written as JSON.';
    else list ($RecordWasSaved, $SaveNotice) = writeFileWithoutFollowing($ScheduleStateFile, $recordText.PHP_EOL, 0600); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderIsPrivate, $recordText, $startedAt, $exitStatus, $pathsAsked, $pathsScanned);
  return array($RecordWasSaved, $SaveNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read how the last scan on a schedule went, from v0.0.7.
// / Accepts nothing. Returns whether a record was read & the record, in that order.
// / A record is believed only where it is the six whole numbers saveScheduleRecord() writes, each one that could be true.
// / The kernel reads it, & only where it is a plain file with one name in a folder nothing but root could replace.
// / It reads 4096 bytes at most, which is many times what a record holds, so a file that never ends cannot fill memory.
// / No record is not a fault. It is what an installation has before a scan has run on a schedule.
function readScheduleRecord() {
  // / Set variables.
  global $ScheduleStateFile, $EnableMemoryProtection;
  $RecordWasRead = $fileWasRead = FALSE;
  $ScheduleRecord = array();
  $recordText = $readNotice = $recordKey = '';
  $decodedRecord = array();
  list ($fileWasRead, $recordText, $readNotice) = readFileWithoutFollowing($ScheduleStateFile, 4096);
  if ($fileWasRead) $decodedRecord = json_decode((string)$recordText, TRUE);
  if (is_array($decodedRecord) && count($decodedRecord) === 6) {
    $RecordWasRead = TRUE;
    foreach (array('Record', 'StartedAt', 'EndedAt', 'ExitStatus', 'PathsAsked', 'PathsScanned') as $recordKey) if (!isset($decodedRecord[$recordKey]) or !is_int($decodedRecord[$recordKey]) or $decodedRecord[$recordKey] < 0) $RecordWasRead = FALSE;
    if ($RecordWasRead && ($decodedRecord['Record'] !== 1 or $decodedRecord['ExitStatus'] > 3 or $decodedRecord['StartedAt'] === 0 or $decodedRecord['EndedAt'] < $decodedRecord['StartedAt'] or $decodedRecord['PathsScanned'] > $decodedRecord['PathsAsked'])) $RecordWasRead = FALSE; }
  if ($RecordWasRead) $ScheduleRecord = $decodedRecord;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ScheduleRecord is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $fileWasRead, $recordText, $readNotice, $recordKey, $decodedRecord);
  return array($RecordWasRead, $ScheduleRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say where the scan on a schedule stands, as a part of this application, from v0.0.7.
// / Accepts nothing. Returns its row, which gatherCoverage() describes.
// / --Scheduled Scan Paths-- is its switch. With no path set & no timer enabled it is off, because nothing asks for it.
// / With a path set it is watching only where systemd says its timer is installed, enabled & running, which the Engine's applicationTimerState() asks.
// /   detached   A path is set & the timer is not installed. --setup --install-service writes it.
// /   unable     A path is set & the timer is written & not enabled, or enabled & not running, or systemd is not running on this server.
// /              It is unable as well where the timer is enabled & no path is set that can be scanned, because each run then scans nothing.
// /              A release installed over this one brings its own config.php, so that is how a schedule is lost without anybody switching it off.
// / The row says what to run for each of those. Nothing is run here but what the Engine asks of systemd, which changes nothing.
// / When a scan last ran on a schedule & how it ended is read from what that run wrote down, & is said whichever way the timer stands.
// / The state is the timer's. A run that could not scan is an event & a warning of its own, & the timer that ran it is still watching.
function scheduleCoverageRow() {
  // / Set variables.
  global $PartCategories, $EnableMemoryProtection;
  $CoverageRow = array('Part' => 'Scheduled scan', 'Kind' => 'timer', 'Category' => 0, 'State' => 'unable', 'Version' => '', 'Note' => '');
  $pathsWereRead = $stateWasAsked = $recordWasRead = FALSE;
  $scanPaths = $pathNotices = $scheduleRecord = array();
  $timerState = array('Installed' => FALSE, 'Enabled' => FALSE, 'Active' => FALSE, 'Next' => '');
  $timerUnit = $entryPoint = $lastRunSentence = $leftOutSentence = '';
  if (is_array($PartCategories) && isset($PartCategories['Scheduled scan'])) $CoverageRow['Category'] = (int)$PartCategories['Scheduled scan'];
  list ($pathsWereRead, $scanPaths, $pathNotices) = scheduledScanPaths();
  if (function_exists('applicationTimerState')) list ($stateWasAsked, $timerState) = applicationTimerState('scan');
  list ($recordWasRead, $scheduleRecord) = readScheduleRecord();
  $timerUnit = engineApplicationSlug().'-scan.timer';
  $entryPoint = engineApplicationEntryPoint();
  if ($recordWasRead) $lastRunSentence = ' It last ran '.date('F j, Y, g:i a', $scheduleRecord['EndedAt']).', scanned '.$scheduleRecord['PathsScanned'].' of '.$scheduleRecord['PathsAsked'].' path(s) & ended with status '.$scheduleRecord['ExitStatus'].'.';
  if (count($pathNotices) > 0) $leftOutSentence = ' '.count($pathNotices).' of its entries cannot be scanned & '.(count($pathNotices) === 1 ? 'is' : 'are').' left out.';
  if (!$pathsWereRead) $CoverageRow['Note'] = '--Scheduled Scan Paths-- in config.php is not text, so nothing can be scanned on a schedule.';
  else if (count($scanPaths) === 0 && count($pathNotices) === 0 && $timerState['Enabled'] !== TRUE) {
    $CoverageRow['State'] = 'off';
    $CoverageRow['Note'] = 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled.'; }
  else if (count($scanPaths) === 0 && count($pathNotices) === 0) $CoverageRow['Note'] = 'Its timer is enabled & --Scheduled Scan Paths-- in config.php is empty, so each run scans nothing.  sudo systemctl disable --now '.$timerUnit.'  switches it off.';
  else if (count($scanPaths) === 0) $CoverageRow['Note'] = '--Scheduled Scan Paths-- in config.php names nothing that can be scanned.';
  else if (!$stateWasAsked) $CoverageRow['Note'] = 'systemd is not running on this server, so nothing HRProtect writes runs the schedule.  sudo php '.$entryPoint.' --app-scan-scheduled  runs it by hand.';
  else if ($timerState['Installed'] !== TRUE) {
    $CoverageRow['State'] = 'detached';
    $CoverageRow['Note'] = 'Its timer is not installed.  sudo php '.$entryPoint.' --setup --install-service  writes it.'; }
  else if ($timerState['Enabled'] !== TRUE) $CoverageRow['Note'] = 'Its timer is written & not enabled.  sudo systemctl enable --now '.$timerUnit.'  enables it.';
  else if ($timerState['Active'] !== TRUE) $CoverageRow['Note'] = 'Its timer is enabled & is not running.  sudo systemctl start '.$timerUnit.'  starts it.';
  else {
    $CoverageRow['State'] = 'ready';
    $CoverageRow['Note'] = 'It scans '.count($scanPaths).' path(s).'.((string)$timerState['Next'] === '' ? '' : ' systemd runs it next on '.(string)$timerState['Next'].'.'); }
  $CoverageRow['Note'] = printableText($CoverageRow['Note'].$leftOutSentence.$lastRunSentence, TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CoverageRow is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $pathsWereRead, $stateWasAsked, $recordWasRead, $scanPaths, $pathNotices, $scheduleRecord, $timerState, $timerUnit, $entryPoint, $lastRunSentence, $leftOutSentence);
  return $CoverageRow; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say where the check of coverage on a schedule stands, as a part of this application, from v0.0.8.
// / Accepts nothing. Returns its row, which gatherCoverage() describes.
// / Its timer is its switch, because it has no setting but a calendar. systemd is asked where the timer stands, by the Engine's applicationTimerState().
// /   off        Its timer is not enabled, whether or not it is written, or systemd is not running on this server. Nothing asks for the check.
// /   unable     Its timer is enabled & is not running.
// /   ready      Its timer is enabled & running, so --app-coverage-scheduled is run without anybody asking.
// / The row says what to run for each of the first two. Nothing is run here but what the Engine asks of systemd, which changes nothing.
// / When a check last looked & what it found is read from what that check wrote down, & is said whichever way the timer stands.
// / Only root can read that, so any other account is told where the timer stands & no more.
// / A timer that runs is not a check that looked. A unit that fails each time it is started leaves its timer enabled & running & nothing written down.
// / So a row that is ready with no record of a check says so to root, with the reason readCoverageRecord() gave. The state is still the timer's,
// / because a timer enabled a minute ago has not failed, & the Engine does not say when a timer last fired.
// / It reports no version, because it is a part of this file & has no file of its own.
function checkCoverageRow() {
  // / Set variables.
  global $PartCategories, $RunningAsRoot, $EnableMemoryProtection;
  $CoverageRow = array('Part' => 'Scheduled check', 'Kind' => 'timer', 'Category' => 0, 'State' => 'off', 'Version' => '', 'Note' => '');
  $stateWasAsked = $recordWasRead = FALSE;
  $coverageRecord = array();
  $timerState = array('Installed' => FALSE, 'Enabled' => FALSE, 'Active' => FALSE, 'Next' => '');
  $timerUnit = $entryPoint = $lastCheckSentence = $recordNotice = '';
  if (is_array($PartCategories) && isset($PartCategories['Scheduled check'])) $CoverageRow['Category'] = (int)$PartCategories['Scheduled check'];
  if (function_exists('applicationTimerState')) list ($stateWasAsked, $timerState) = applicationTimerState('coverage');
  list ($recordWasRead, $coverageRecord, $recordNotice) = readCoverageRecord();
  $timerUnit = engineApplicationSlug().'-coverage.timer';
  $entryPoint = engineApplicationEntryPoint();
  if ($recordWasRead) $lastCheckSentence = ' It last looked '.date('F j, Y, g:i a', $coverageRecord['CheckedAt']).' & found coverage '.($coverageRecord['Whole'] === TRUE ? 'whole' : 'not whole').'.';
  if (!$stateWasAsked) $CoverageRow['Note'] = 'systemd is not running on this server, so nothing HRProtect writes looks at these parts on a schedule.  sudo php '.$entryPoint.' --app-coverage-scheduled  looks once.';
  else if ($timerState['Enabled'] !== TRUE && $timerState['Installed'] !== TRUE) $CoverageRow['Note'] = 'Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php '.$entryPoint.' --setup --install-service  writes it.';
  else if ($timerState['Enabled'] !== TRUE) $CoverageRow['Note'] = 'Its timer is written & not enabled, so a part that stops watching is found when somebody asks.  sudo systemctl enable --now '.$timerUnit.'  enables it.';
  else if ($timerState['Active'] !== TRUE) {
    $CoverageRow['State'] = 'unable';
    $CoverageRow['Note'] = 'Its timer is enabled & is not running.  sudo systemctl start '.$timerUnit.'  starts it.'; }
  else {
    $CoverageRow['State'] = 'ready';
    $CoverageRow['Note'] = 'It looks at every part without being asked.'.((string)$timerState['Next'] === '' ? '' : ' systemd runs it next on '.(string)$timerState['Next'].'.');
    // / Root is told that no check has written anything down, & why. Nothing else in this application would say that the timer runs & the check does not.
    if (!$recordWasRead && $RunningAsRoot === TRUE) $lastCheckSentence = ' '.$recordNotice; }
  $CoverageRow['Note'] = printableText($CoverageRow['Note'].$lastCheckSentence, TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CoverageRow is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $stateWasAsked, $recordWasRead, $coverageRecord, $timerState, $timerUnit, $entryPoint, $lastCheckSentence, $recordNotice);
  return $CoverageRow; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a part & the state it stands in are fit to be written down by a check of coverage, from v0.0.8.
// / Accepts the name of the part & its state, in that order. Returns TRUE where both are.
// / A name is text that is not empty & that printableText() would not change, as the name of every row gatherCoverage() makes is.
// / A state is one of the five gatherCoverage() names.
// / saveCoverageRecord() asks before it writes a part down & readCoverageRecord() before it believes one, so nothing is written that would not be read back.
function coveragePartIsRecordable($partName, $partState) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PartIsRecordable = FALSE;
  $PartIsRecordable = (is_string($partName) && $partName !== '' && printableText($partName, TRUE) === $partName && in_array($partState, array('ready', 'off', 'detached', 'refused', 'unable'), TRUE));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $partName, $partState);
  return $PartIsRecordable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write down what a check of coverage on a schedule saw, from v0.0.8.
// / Accepts the rows gatherCoverage() made & whether it found coverage whole, in that order.
// / Returns whether it was written & the reason it was not, in that order.
// / It is one small file, coverage.state, in the scan folder, which only root can open.
// / The next check reads it to say which part has stopped watching since, & --app-coverage reads it to say when a check last looked.
// / It holds each part once, by name, with the state it stood in. It holds nothing of why, because the row of a part says why each time it is asked.
// / A part coveragePartIsRecordable() refuses is left out, & so is the second of two rows with one name.
// / A record is 65536 bytes at most, which is what readCoverageRecord() reads. One that would be longer is not written, so nothing is written that could not be read back.
// / The kernel writes it whole or not at all, & only where the scan folder is root's alone.
function saveCoverageRecord($coverageRows, $coverageIsWhole) {
  // / Set variables.
  global $ScanWorkLoc, $CoverageStateFile, $EnableMemoryProtection;
  $RecordWasSaved = $folderIsPrivate = FALSE;
  $SaveNotice = $recordText = '';
  $recordParts = $namesWritten = $coverageRow = array();
  list ($folderIsPrivate, $SaveNotice) = claimPrivateFolder($ScanWorkLoc);
  if ($folderIsPrivate) {
    foreach ((array)$coverageRows as $coverageRow) {
      if (!is_array($coverageRow) or !isset($coverageRow['Part'], $coverageRow['State']) or !coveragePartIsRecordable($coverageRow['Part'], $coverageRow['State']) or isset($namesWritten[$coverageRow['Part']])) continue;
      $namesWritten[$coverageRow['Part']] = TRUE;
      $recordParts[] = array('Part' => $coverageRow['Part'], 'State' => $coverageRow['State']); }
    $recordText = (string)json_encode(array('Record' => 1, 'CheckedAt' => time(), 'Whole' => ($coverageIsWhole === TRUE), 'Parts' => $recordParts));
    if ($recordText === '') $SaveNotice = 'What the check of coverage saw could not be written as JSON.';
    else if (strlen($recordText) >= 65536) $SaveNotice = 'What the check of coverage saw is more than a record holds.';
    else list ($RecordWasSaved, $SaveNotice) = writeFileWithoutFollowing($CoverageStateFile, $recordText.PHP_EOL, 0600); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderIsPrivate, $recordText, $recordParts, $namesWritten, $coverageRow, $coverageRows, $coverageIsWhole);
  return array($RecordWasSaved, $SaveNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what the last check of coverage on a schedule wrote down, from v0.0.8.
// / Accepts nothing. Returns whether a record was read, the record & why none was read, in that order.
// / A record is believed only where it is the four things saveCoverageRecord() writes & nothing else: the number 1, when the check looked,
// / whether it found coverage whole, & a list of parts, each once, with the state it stood in, as coveragePartIsRecordable() holds each to.
// / The record that is returned holds CheckedAt, Whole & Parts, & Parts is the state of each part keyed by its name.
// / The kernel reads the file, & only where it is a plain file with one name in a folder nothing but root could replace.
// / It reads 65536 bytes at most, so a file that never ends cannot fill memory, & a record cut there is not believed.
// / No record is not a fault. It is what an installation has before a check has run.
// / The reason says which of three things it is: that there is no file, that the file could not be read, or that what it holds is no record.
// / The second & the third are what a record somebody took away or changed looks like, so the check that meets one says which.
function readCoverageRecord() {
  // / Set variables.
  global $CoverageStateFile, $EnableMemoryProtection;
  $RecordWasRead = $fileWasRead = FALSE;
  $CoverageRecord = array();
  $RecordNotice = $recordText = $readNotice = '';
  $decodedRecord = $recordParts = $recordPart = array();
  $partIndex = $partsLookedAt = 0;
  list ($fileWasRead, $recordText, $readNotice) = readFileWithoutFollowing($CoverageStateFile, 65536);
  if ($fileWasRead) $decodedRecord = json_decode((string)$recordText, TRUE);
  if (is_array($decodedRecord) && count($decodedRecord) === 4 && isset($decodedRecord['Record'], $decodedRecord['CheckedAt'], $decodedRecord['Whole'], $decodedRecord['Parts']) && $decodedRecord['Record'] === 1 && is_int($decodedRecord['CheckedAt']) && $decodedRecord['CheckedAt'] > 0 && is_bool($decodedRecord['Whole']) && is_array($decodedRecord['Parts'])) {
    $RecordWasRead = TRUE;
    foreach ($decodedRecord['Parts'] as $partIndex => $recordPart) {
      // / A list of parts is numbered from 0 with no number left out, as JSON writes a list. Parts keyed by anything else were written by nothing here.
      if ($partIndex !== $partsLookedAt or !is_array($recordPart) or count($recordPart) !== 2 or !isset($recordPart['Part'], $recordPart['State']) or !coveragePartIsRecordable($recordPart['Part'], $recordPart['State']) or isset($recordParts[$recordPart['Part']])) $RecordWasRead = FALSE;
      else $recordParts[$recordPart['Part']] = $recordPart['State'];
      $partsLookedAt++; } }
  if ($RecordWasRead) $CoverageRecord = array('CheckedAt' => $decodedRecord['CheckedAt'], 'Whole' => $decodedRecord['Whole'], 'Parts' => $recordParts);
  else if ($fileWasRead) $RecordNotice = 'What the last check wrote down is not what a check writes, so none of it was believed.';
  else {
    clearstatcache(TRUE, (string)$CoverageStateFile);
    if (@lstat((string)$CoverageStateFile) === FALSE) $RecordNotice = 'No check on a schedule has written down what it saw.';
    else $RecordNotice = 'What the last check wrote down could not be read. '.$readNotice; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CoverageRecord is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $fileWasRead, $recordText, $readNotice, $decodedRecord, $recordParts, $recordPart, $partIndex, $partsLookedAt);
  return array($RecordWasRead, $CoverageRecord, $RecordNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say which parts stopped watching, & which are watching that were not, between two checks of coverage, from v0.0.8.
// / Accepts the parts the last check wrote down, as the state of each keyed by its name, & the rows gatherCoverage() made now, in that order.
// / Returns the changes, in the order of the rows, each a list keyed by name: Part, Change, From, To, Category & Note.
// /   lost       The part was ready at the last check & is not now. To is the state it stands in.
// /              To is unlisted where it is no longer a part at all, as a pipeline somebody took out of the contract is. Those come last.
// /   gained     The part was listed & not ready at the last check, & is ready now.
// / Nothing else is a change here. A part that was not ready has not stopped watching, whichever of the other four states it moves between,
// / & its row says where it stands each time anybody asks. A part the last check did not list is new, & nothing is said of it.
// / Category is the thing the part works for. It is 4, the blue team, where this application has not placed the part, because an event has no category 0.
// / Note is why the part stands where it does now, as its row says it, & is empty for a part that is no longer listed.
// / A row coveragePartIsRecordable() refuses is passed over, & so is the second of two rows with one name, as saveCoverageRecord() passes over both.
// / This decides & does nothing else. noteCoverageChange() logs each change & keeps the event of it.
function coverageChanges($earlierParts, $coverageRows) {
  // / Set variables.
  global $PartCategories, $EnableMemoryProtection;
  $CoverageChanges = array();
  $partsNow = $coverageRow = array();
  $partName = $earlierState = $stateNow = '';
  $partCategory = 0;
  foreach ((array)$coverageRows as $coverageRow) {
    if (!is_array($coverageRow) or !isset($coverageRow['Part'], $coverageRow['State']) or !coveragePartIsRecordable($coverageRow['Part'], $coverageRow['State']) or isset($partsNow[$coverageRow['Part']])) continue;
    redeclare($partName, $coverageRow['Part']);
    redeclare($stateNow, $coverageRow['State']);
    $partsNow[$partName] = $stateNow;
    if (!is_array($earlierParts) or !isset($earlierParts[$partName]) or !is_string($earlierParts[$partName])) continue;
    redeclare($earlierState, $earlierParts[$partName]);
    // / A part that was ready & is ready, or was not & is not, has neither stopped watching nor begun to.
    if (($earlierState === 'ready') === ($stateNow === 'ready')) continue;
    redeclare($partCategory, (isset($coverageRow['Category']) && is_int($coverageRow['Category']) && $coverageRow['Category'] >= 1 && $coverageRow['Category'] <= 4) ? $coverageRow['Category'] : 4);
    $CoverageChanges[] = array('Part' => $partName, 'Change' => ($stateNow === 'ready' ? 'gained' : 'lost'), 'From' => $earlierState, 'To' => $stateNow, 'Category' => $partCategory, 'Note' => ((isset($coverageRow['Note']) && is_string($coverageRow['Note'])) ? $coverageRow['Note'] : '')); }
  if (is_array($earlierParts)) foreach ($earlierParts as $partName => $earlierState) {
    if ($earlierState !== 'ready' or isset($partsNow[$partName])) continue;
    redeclare($partCategory, (is_array($PartCategories) && isset($PartCategories[$partName]) && is_int($PartCategories[$partName]) && $PartCategories[$partName] >= 1 && $PartCategories[$partName] <= 4) ? $PartCategories[$partName] : 4);
    $CoverageChanges[] = array('Part' => (string)$partName, 'Change' => 'lost', 'From' => 'ready', 'To' => 'unlisted', 'Category' => $partCategory, 'Note' => ''); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CoverageChanges is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $partsNow, $coverageRow, $partName, $earlierState, $stateNow, $partCategory, $earlierParts, $coverageRows);
  return $CoverageChanges; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say that a part stopped watching, or is watching that was not, & to keep the event of it, from v0.0.8.
// / Accepts one change, as coverageChanges() returns it, & when the last check looked, in that order.
// / Returns the sentence that says it, which the command prints.
// / Each is a warning in the log, because it is what an administrator should know has happened, & the log is kept whether or not the event record is.
// / Each is an event as well, coverage.lost or coverage.gained, of the category the part works for.
// / A part that stopped watching & is now detached, refused or unable is of high severity, because nobody chose that.
// / One that is now off, or is no longer listed, is of medium severity, because somebody with root did.
// / A part that is watching is of severity info.
// / Whatever a change holds is made fit to print here, whoever made the change.
// / Nothing is done differently where the event could not be kept. noteEvent() says so once for a command.
function noteCoverageChange($coverageChange, $lastCheckedAt) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ChangeSentence = '';
  $changeFacts = array();
  $partName = $earlierState = $stateNow = $rowNote = $sinceText = $shownState = $eventSeverity = '';
  $partCategory = 4;
  $eventWasNoted = FALSE;
  $changeFacts = array_merge(array('Part' => '', 'Change' => 'lost', 'From' => '', 'To' => '', 'Category' => 4, 'Note' => ''), is_array($coverageChange) ? $coverageChange : array());
  $partName = printableText($changeFacts['Part'], TRUE);
  $earlierState = printableText($changeFacts['From'], TRUE);
  $stateNow = printableText($changeFacts['To'], TRUE);
  $rowNote = printableText($changeFacts['Note'], TRUE);
  if (is_int($changeFacts['Category']) && $changeFacts['Category'] >= 1 && $changeFacts['Category'] <= 4) $partCategory = $changeFacts['Category'];
  $sinceText = date('F j, Y, g:i a', (int)$lastCheckedAt);
  if ($changeFacts['Change'] === 'gained') {
    $ChangeSentence = $partName.' is watching. It was '.$earlierState.' at the last check, on '.$sinceText.', & is ready.';
    warningEntry('A part is watching that was not. '.$partName.' was '.$earlierState.' at the last check of coverage, on '.$sinceText.', & is ready.');
    $eventWasNoted = noteEvent(array('Source' => 'coverage', 'Kind' => 'coverage.gained', 'Category' => $partCategory, 'Severity' => 'info', 'Summary' => $ChangeSentence, 'Subject' => array('Part' => $partName), 'Detail' => array('From' => $earlierState, 'To' => 'ready', 'Note' => $rowNote, 'LastCheckedAt' => (int)$lastCheckedAt))); }
  else {
    $shownState = ($stateNow === 'unlisted') ? 'no longer a part of this installation' : $stateNow;
    $eventSeverity = in_array($stateNow, array('detached', 'refused', 'unable'), TRUE) ? 'high' : 'medium';
    $ChangeSentence = rtrim($partName.' stopped watching. It was '.$earlierState.' at the last check, on '.$sinceText.', & is '.$shownState.'. '.$rowNote);
    warningEntry(rtrim('A part stopped watching. '.$partName.' was '.$earlierState.' at the last check of coverage, on '.$sinceText.', & is '.$shownState.'. '.$rowNote));
    $eventWasNoted = noteEvent(array('Source' => 'coverage', 'Kind' => 'coverage.lost', 'Category' => $partCategory, 'Severity' => $eventSeverity, 'Summary' => $ChangeSentence, 'Subject' => array('Part' => $partName), 'Detail' => array('From' => $earlierState, 'To' => $stateNow, 'Note' => $rowNote, 'LastCheckedAt' => (int)$lastCheckedAt))); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ChangeSentence is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $changeFacts, $partName, $earlierState, $stateNow, $rowNote, $sinceText, $shownState, $eventSeverity, $partCategory, $eventWasNoted, $coverageChange, $lastCheckedAt);
  return $ChangeSentence; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say that a check of coverage has no earlier check to compare with, & to keep the event of it, from v0.0.8.
// / Accepts the rows gatherCoverage() made, whether it found coverage whole & why no record of an earlier check was read, in that order.
// / Returns the sentence that says it, which the command prints.
// / The first check an installation runs is one. So is a check that finds what the last one wrote down gone or changed,
// / which is why it is a warning & an event & is not left unsaid: where nobody installed anything, something took the record away.
// / The event is coverage.baseline, of category 4, the blue team. It holds every part with the state it stands in, so the record says what such a check saw.
// / It is of severity info where coverage is whole, & medium where it is not.
// / Nothing is done differently where the event could not be kept. noteEvent() says so once for a command.
function noteCoverageBaseline($coverageRows, $coverageIsWhole, $recordNotice) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BaselineSentence = '';
  $partStates = $coverageRow = array();
  $shownNotice = $foundSentence = '';
  $eventWasNoted = FALSE;
  foreach ((array)$coverageRows as $coverageRow) if (is_array($coverageRow) && isset($coverageRow['Part'], $coverageRow['State']) && coveragePartIsRecordable($coverageRow['Part'], $coverageRow['State'])) $partStates[] = array('Part' => $coverageRow['Part'], 'State' => $coverageRow['State']);
  $shownNotice = printableText($recordNotice, TRUE);
  $foundSentence = ($coverageIsWhole === TRUE) ? 'It listed '.count($partStates).' part(s) & found coverage whole.' : rtrim('It listed '.count($partStates).' part(s) & found coverage not whole. '.coverageShortfall($coverageRows));
  $BaselineSentence = rtrim('This check has no earlier one to compare with, so it says nothing of what changed. '.$shownNotice);
  warningEntry(rtrim('A check of coverage on a schedule had no earlier one to compare with, so it said nothing of what changed. '.$shownNotice));
  $eventWasNoted = noteEvent(array('Source' => 'coverage', 'Kind' => 'coverage.baseline', 'Category' => 4, 'Severity' => ($coverageIsWhole === TRUE ? 'info' : 'medium'), 'Summary' => 'A check of coverage had no earlier one to compare with. '.$foundSentence, 'Detail' => array('Whole' => ($coverageIsWhole === TRUE), 'Parts' => $partStates, 'Notice' => $shownNotice)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $BaselineSentence is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $partStates, $coverageRow, $shownNotice, $foundSentence, $eventWasNoted, $coverageRows, $coverageIsWhole, $recordNotice);
  return $BaselineSentence; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load every pipeline that is no scanner, as its first use would load it, & to say in its row whether it could be.
// / Accepts the rows gatherCoverage() made. Returns the rows as they now stand.
// / The Engine keeps a pipeline whose declarations are in order, & loads its code only when something is dispatched to it.
// / So a quarantine whose pipeline.php is gone is kept, & is found out by the first file a scan tries to quarantine.
// / The Engine's loadPipelineCore() is what a dispatch calls, so it is asked here. It loads the code & runs none of its functions, & it says in the log why it could not.
// / A pipeline is loaded where its row is ready or off, because a part that is switched off is switched on by one line of config.php.
// / One that cannot be loaded is unable, whatever it was. A scanner is not loaded here, because handing it a file loads it.
function loadCoverageRows($coverageRows) {
  // / Set variables.
  global $Pipelines, $EnableMemoryProtection;
  $LoadedRows = $coverageRow = array();
  $pipelineIsReady = FALSE;
  $partName = $entryPointName = '';
  $rowIndex = 0;
  $LoadedRows = is_array($coverageRows) ? array_values($coverageRows) : array();
  foreach ($LoadedRows as $rowIndex => $coverageRow) {
    if (!is_array($coverageRow) or !isset($coverageRow['Part'], $coverageRow['Kind'], $coverageRow['State'], $coverageRow['Note'])) continue;
    if ($coverageRow['Kind'] === 'scanner' or !in_array($coverageRow['State'], array('ready', 'off'), TRUE)) continue;
    redeclare($partName, (string)$coverageRow['Part']);
    // / The Event Core is a row & no pipeline, so it is passed over here. eventCoreCoverageRow() loaded it.
    // / The scan on a schedule & the check on a schedule are rows & no pipelines either, & neither has code of its own to load.
    if (!is_array($Pipelines) or !isset($Pipelines[$partName])) continue;
    list ($pipelineIsReady, $entryPointName) = loadPipelineCore($partName);
    if ($pipelineIsReady === TRUE) $LoadedRows[$rowIndex]['Note'] = trim((string)$coverageRow['Note'].' Its code loads.');
    else {
      $LoadedRows[$rowIndex]['State'] = 'unable';
      $LoadedRows[$rowIndex]['Note'] = 'Its code could not be loaded. The log says why.'; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LoadedRows is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $coverageRow, $pipelineIsReady, $partName, $entryPointName, $rowIndex, $coverageRows);
  return $LoadedRows; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hand every scanner that could be run a file of this application's own, & to say in its row what each made of it.
// / Accepts the rows gatherCoverage() made. Returns whether every scanner that could be asked was, whether none was asked because the lock is held,
// / the rows as they now stand & what else an administrator should be told, in that order.
// /
// / A scanner writes into the scan folder & is handed a file from it, so this is done under the lock that keeps two scans apart, which prepareScanFolders() takes.
// / A scan that is started meanwhile is refused as another scan would refuse it, & while a scan is running no scanner is asked here.
// / A scanner is asked where its row is ready or off & a scan that named it would run it. One whose tools are not installed is not asked,
// / & neither is one whose scanner another pipeline provides, because no scan could run either, & the row of each already says so.
// / A scanner that judges the file keeps its state, & its row says so, & what it called the file where that was not clean.
// / One that cannot judge it is unable, whatever it was, as a scan would find it & set it aside.
// / What the scanners were handed & what they wrote is taken away again, as a scan takes it away, & the lock is given up.
function probeCoverageRows($coverageRows) {
  // / Set variables.
  global $Pipelines, $ScanStageDir, $ScanScratchDir, $EnableMemoryProtection;
  $EveryScannerWasAsked = $LockIsHeld = $scanMayStart = $probeWasMade = $scannerCanJudge = $treeWasRemoved = FALSE;
  $ProbedRows = $ProbeNotes = $coverageRow = array();
  $prepareNotice = $partName = $familyName = $probeVerdict = $removalNotice = $workFolder = '';
  $lockHandle = FALSE;
  $rowIndex = 0;
  $ProbedRows = is_array($coverageRows) ? array_values($coverageRows) : array();
  list ($scanMayStart, $lockHandle, $prepareNotice, $LockIsHeld) = prepareScanFolders();
  if ($scanMayStart !== TRUE) $ProbeNotes[] = 'No scanner was handed a file to judge. '.$prepareNotice;
  else {
    $EveryScannerWasAsked = TRUE;
    foreach ($ProbedRows as $rowIndex => $coverageRow) {
      if (!is_array($coverageRow) or !isset($coverageRow['Part'], $coverageRow['Kind'], $coverageRow['State'], $coverageRow['Note'])) continue;
      if ($coverageRow['Kind'] !== 'scanner' or !in_array($coverageRow['State'], array('ready', 'off'), TRUE)) continue;
      redeclare($partName, (string)$coverageRow['Part']);
      redeclare($familyName, (is_array($Pipelines) && isset($Pipelines[$partName]['Family']) && is_string($Pipelines[$partName]['Family'])) ? strtolower($Pipelines[$partName]['Family']) : '');
      if ($familyName === '' or scannerPipelineFolder($familyName) !== $partName or !scannerIsInstalled($familyName)) continue;
      list ($probeWasMade, $scannerCanJudge, $probeVerdict) = probeScanner($familyName);
      if ($probeWasMade !== TRUE) {
        $EveryScannerWasAsked = FALSE;
        $ProbeNotes[] = $partName.' was not handed a file to judge, because the file could not be made in the scan folder.'; }
      else if ($scannerCanJudge !== TRUE) {
        $ProbedRows[$rowIndex]['State'] = 'unable';
        $ProbedRows[$rowIndex]['Note'] = 'It could not judge a file of this application\'s own, & '.((string)$probeVerdict === '' ? 'said nothing of it' : 'called it '.printableText((string)$probeVerdict, TRUE)).'.'; }
      else $ProbedRows[$rowIndex]['Note'] = trim((string)$coverageRow['Note'].' It judged a file of this application\'s own'.((string)$probeVerdict === 'clean' ? '.' : ', & called it '.printableText((string)$probeVerdict, TRUE).'.')); }
    foreach (array($ScanStageDir, $ScanScratchDir) as $workFolder) {
      list ($treeWasRemoved, $removalNotice) = removeTreeWithoutFollowing($workFolder);
      if (!$treeWasRemoved) warningEntry('What a scanner was handed or wrote in '.$workFolder.' could not be removed. '.$removalNotice); } }
  if (is_resource($lockHandle)) {
    @flock($lockHandle, LOCK_UN);
    @fclose($lockHandle); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ProbedRows & $ProbeNotes are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $scanMayStart, $probeWasMade, $scannerCanJudge, $treeWasRemoved, $coverageRow, $prepareNotice, $partName, $familyName, $probeVerdict, $removalNotice, $workFolder, $lockHandle, $rowIndex, $coverageRows);
  return array($EveryScannerWasAsked, $LockIsHeld, $ProbedRows, $ProbeNotes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name every part that is expected & is not watching, in one sentence.
// / Accepts the rows gatherCoverage() made. Returns the sentence, which is empty where no part is detached, refused or unable.
// / It is the one place that says which states are a part not watching. gatherCoverage() asks it whether coverage is whole,
// / --app-coverage ends what it prints with it & logs it, & a scan says it in a note, so none of them can name different parts.
function coverageShortfall($coverageRows) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ShortfallSentence = '';
  $partsNotReady = $coverageRow = array();
  foreach ((array)$coverageRows as $coverageRow) {
    if (!is_array($coverageRow) or !isset($coverageRow['Part'], $coverageRow['State'])) continue;
    if (in_array($coverageRow['State'], array('detached', 'refused', 'unable'), TRUE)) $partsNotReady[] = printableText((string)$coverageRow['Part'], TRUE).' is '.$coverageRow['State']; }
  if (count($partsNotReady) > 0) $ShortfallSentence = implode(', ', $partsNotReady).'.';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $partsNotReady, $coverageRow, $coverageRows);
  return $ShortfallSentence; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say where every part of this application stands: which are watching, which are not, & why.
// / Accepts whether each part is to be tried as well as looked at.
// / Returns whether the parts could be listed, whether coverage is whole, a row for each part, what else an administrator should be told
// / & whether every scanner that could be asked was handed a file, in that order.
// /
// / A part is a pipeline the contract accepts, the Event Core, from v0.0.7 the scan on a schedule, or from v0.0.8 the check of coverage on a schedule.
// / A row holds Part, Kind, Category, State, Version & Note, each fit to print.
// / Category is which of the four things this application protects or serves the part works for, by number, & 0 where this application has not placed it.
// /   ready      It is installed, it is the version that is pinned & it is switched on.
// /   off        Nothing asks for it as config.php stands: a scanner that is not the default, a quarantine no verdict is sent to, a record that is switched off,
// /              a schedule with no path set, a check whose timer nobody enabled.
// /   detached   It is not installed.
// /   refused    It is installed, & it is not the version that is pinned, or what it declares was refused.
// /   unable     It is installed, pinned & switched on, & it cannot do its work.
// / Nothing is run to learn this unless $probeParts is TRUE. Then loadCoverageRows() loads every pipeline that is no scanner, & probeCoverageRows() hands every scanner a file.
// / Coverage is whole where no part is detached, refused or unable, & one scanner at least is ready. A part that is off is not counted against it,
// / because somebody switched it off. Where the scanners were to be handed a file & could not be, coverage is not whole, because a scan could not start either.
// / A lock that is held, by a scan that is running or by another --app-coverage --probe, is the one reason that is no fault.
// / Coverage is then whole or not by what was looked at, & the last return value says no scanner was asked.
// / The parts cannot be listed where the Pipeline Core is not loaded, or the contract accepts no pipeline. The first return value says so, & the reason is the only note.
function gatherCoverage($probeParts) {
  // / Set variables.
  global $Pipelines, $DefaultVirusScanner, $EnableMemoryProtection;
  $CoverageWasGathered = $CoverageIsWhole = $ScannersWereAsked = $everyScannerWasAsked = $lockIsHeld = FALSE;
  $CoverageRows = $CoverageNotes = $acceptedPipelines = $coverageRow = $probeNotes = array();
  $folderName = $acceptedVersion = $probeNote = $defaultScanner = '';
  $readyScanners = 0;
  if (!function_exists('scannerIsInstalled') or !is_array($Pipelines)) $CoverageNotes[] = 'The Pipeline Core is not loaded, so no pipeline can be run.';
  else {
    $acceptedPipelines = getAcceptedPipelines();
    if (!is_array($acceptedPipelines) or count($acceptedPipelines) === 0) $CoverageNotes[] = 'The contract accepts no pipeline, so there is no part to list.';
    else {
      foreach ($acceptedPipelines as $folderName => $acceptedVersion) $CoverageRows[] = pipelineCoverageRow((string)$folderName, $acceptedVersion);
      $CoverageRows[] = eventCoreCoverageRow();
      $CoverageRows[] = scheduleCoverageRow();
      $CoverageRows[] = checkCoverageRow();
      if ($probeParts === TRUE) {
        $CoverageRows = loadCoverageRows($CoverageRows);
        list ($everyScannerWasAsked, $lockIsHeld, $CoverageRows, $probeNotes) = probeCoverageRows($CoverageRows);
        foreach ((array)$probeNotes as $probeNote) $CoverageNotes[] = (string)$probeNote; }
      foreach ($CoverageRows as $coverageRow) if ($coverageRow['Kind'] === 'scanner' && $coverageRow['State'] === 'ready') $readyScanners++;
      if ($readyScanners === 0) {
        $defaultScanner = printableText(strtolower(trim((string)$DefaultVirusScanner)), TRUE);
        $CoverageNotes[] = 'No scanner is ready for a scan that names none. --Default Virus Scanner-- in config.php is '.($defaultScanner === '' ? 'empty' : $defaultScanner).'.'; }
      $CoverageIsWhole = (coverageShortfall($CoverageRows) === '' && $readyScanners > 0 && ($probeParts !== TRUE or $everyScannerWasAsked === TRUE or $lockIsHeld === TRUE));
      $ScannersWereAsked = ($probeParts === TRUE && $everyScannerWasAsked === TRUE);
      $CoverageWasGathered = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CoverageRows & $CoverageNotes are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $everyScannerWasAsked, $lockIsHeld, $acceptedPipelines, $coverageRow, $probeNotes, $folderName, $acceptedVersion, $probeNote, $defaultScanner, $readyScanners, $probeParts);
  return array($CoverageWasGathered, $CoverageIsWhole, $CoverageRows, $CoverageNotes, $ScannersWereAsked); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-scan, which scans a file or a folder.
// / Accepts the path & the scanner the operator named, in that order. Returns the exit status.
// /   0  Everything was read & nothing was found.
// /   1  Something infected or suspicious was found, whatever was done with it.
// /   2  The command could not run as it was given.
// /   3  Nothing was found, & not everything was read in full & judged by every scanner asked for, so the scan cannot call what it was given clean.
// / A script that runs a scan reads the status, so the four never overlap, & a threat outranks an unread file.
// / This decides what is scanned & by what. performScan() scans, for this & for a scan in the background alike.
function runScanCommand($scanTarget, $requestedScanner) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $targetIsUsable = $scannersAreResolved = FALSE;
  $targetPath = $targetNotice = $scannerNotice = '';
  $scannerNames = array();
  list ($targetIsUsable, $targetPath, $targetNotice) = resolveScanTarget($scanTarget);
  list ($scannersAreResolved, $scannerNames, $scannerNotice) = resolveScanners($requestedScanner);
  if (!$targetIsUsable) print($Lol.$targetNotice.$Lol.$Lol.'  php '.engineApplicationEntryPoint().' --app-scan PATH [SCANNER] [--detach]'.$Lol.$Lol);
  else if (!$scannersAreResolved) print($Lol.$scannerNotice.$Lol.$Lol);
  else $CommandStatus = performScan($targetPath, $scannerNames, '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $targetIsUsable, $scannersAreResolved, $targetPath, $targetNotice, $scannerNotice, $scannerNames, $scanTarget, $requestedScanner);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to scan what has been decided can be scanned, in the foreground or as a worker.
// / Accepts the real path, the scanners & the identifier a worker was started with, which is empty for a scan in the foreground, in that order.
// / Returns the exit status, as runScanCommand() describes it.
// / It takes the lock, walks, judges, removes what it staged, writes the report & says what it found.
// / It writes down how far it is in scan.state, when it begins, as it reads & when it ends, & it obeys a request to stop.
// / A scan in the foreground is named here. A worker brings the name it was started with, so whoever started it knows it.
// / A scan that began, one that ended & one that could not start is each an event. One refused because another is running is not.
// / It asks what was watching as it begins, for its report, & says in a note where a part that is expected was not. It does nothing differently because of the answer.
// / Nothing here waits on an event or does anything differently because one could not be kept.
function performScan($targetPath, $scannerNames, $workerIdentifier) {
  // / Set variables.
  global $ScanTally, $ScanNotes, $ScanStopReason, $ScanStageDir, $ScanScratchDir, $ScanIdentifier, $ScanIsDetached, $ScanTargetPath, $ScanScannerNames, $ScanStartedAt, $ScanStopFile, $ScanCoverage, $WriteScanReports, $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $scanMayStart = $anotherScanRuns = $walkCompleted = $recordIsReset = $reportWasWritten = $summaryWasPrinted = $treeWasRemoved = $stateWasSaved = $fileWasRemoved = $signalsAreSet = $failureWasNoted = $startWasNoted = $endWasNoted = $coverageWasGathered = $coverageIsWhole = FALSE;
  $prepareNotice = $reportPath = $removalNotice = $stateNotice = $fewerSentence = '';
  $coverageRows = $coverageNotes = array();
  $lockHandle = FALSE;
  $recordIsReset = resetScanRecord();
  list ($scanMayStart, $lockHandle, $prepareNotice, $anotherScanRuns) = prepareScanFolders();
  if ($scanMayStart) {
    $ScanStartedAt = time();
    $ScanIsDetached = scanIdentifierIsValid($workerIdentifier);
    $ScanIdentifier = $ScanIsDetached ? (string)$workerIdentifier : date('Ymd-His', $ScanStartedAt).'-'.bin2hex(random_bytes(6));
    $ScanTargetPath = (string)$targetPath;
    $ScanScannerNames = array_values((array)$scannerNames);
    // / A scan that cannot write down that it began could be neither seen nor stopped, so it does not begin. The two folders made for it are taken away again.
    list ($stateWasSaved, $stateNotice) = saveScanState('running', 0, '');
    if (!$stateWasSaved) {
      $scanMayStart = FALSE;
      $prepareNotice = 'What a scan writes down about itself could not be written. '.$stateNotice;
      list ($treeWasRemoved, $removalNotice) = removeTreeWithoutFollowing($ScanStageDir);
      list ($treeWasRemoved, $removalNotice) = removeTreeWithoutFollowing($ScanScratchDir); } }
  if (!$scanMayStart) {
    if ($anotherScanRuns) warningEntry('A scan of '.printableText($targetPath, TRUE).' was refused, because another scan is running, or  --app-coverage --probe  is.');
    else {
      errorEntry('A scan could not start! '.$prepareNotice, 50000, FALSE);
      $failureWasNoted = noteScanFailure($targetPath, $prepareNotice, scanIdentifierIsValid($workerIdentifier)); }
    print($Lol.'The scan could not start. '.$prepareNotice.$Lol);
    if (!$anotherScanRuns) print($Lol.'  sudo php '.engineApplicationEntryPoint().' -fp    Makes the folders a scan works in & gives each to root.'.$Lol);
    print($Lol); }
  else {
    // / From here until it has written down that it ended, a signal to end stops the scan between two files instead of where it stands.
    // / Where PHP cannot handle a signal the scan says so, as the Core Manager does, & runs as it always did.
    $signalsAreSet = watchForScanSignals(TRUE);
    logEntry('A scan of '.printableText($targetPath, TRUE).' began with '.implode(' & ', $scannerNames).', as '.$ScanIdentifier.'.');
    $startWasNoted = noteEvent(array('Source' => 'scan', 'Kind' => 'scan.started', 'Category' => 1, 'Severity' => 'info', 'Summary' => 'A scan of '.printableText($targetPath, TRUE).' began with '.implode(' & ', $scannerNames).'.', 'Subject' => array_merge(eventPathFields($targetPath), array('ScanId' => (string)$ScanIdentifier)), 'Detail' => array('Scanners' => array_values((array)$scannerNames), 'Detached' => (bool)$ScanIsDetached)));
    if (!$signalsAreSet) warningEntry('The scan '.$ScanIdentifier.' cannot answer a signal to end, because PHP cannot handle one here. A signal ends it where it stands.');
    // / What was watching as this scan began is kept for its report. No scanner is asked anything for it, & the scan does nothing differently because of it.
    // / Where a part that is expected was not watching a note says so, because a scan that found nothing with a part missing is not one that found nothing with every part there.
    // / It is the first note of the scan, which resetScanRecord() began with none, so the limit on notes is not asked about here.
    list ($coverageWasGathered, $coverageIsWhole, $coverageRows, $coverageNotes) = gatherCoverage(FALSE);
    $ScanCoverage = array('Whole' => ($coverageWasGathered === TRUE && $coverageIsWhole === TRUE), 'Parts' => array_values((array)$coverageRows), 'Notes' => array_map('strval', array_values((array)$coverageNotes)));
    if ($coverageWasGathered !== TRUE) warningEntry('The scan '.$ScanIdentifier.' could not say what was watching when it began, so its report does not. '.implode(' ', $ScanCoverage['Notes']));
    else if ($coverageIsWhole !== TRUE) $ScanNotes[] = implode(' ', array_filter(array('Not every part of HRProtect was watching as this scan began.', coverageShortfall($coverageRows), implode(' ', $ScanCoverage['Notes']), 'Run  --app-coverage  to see each part.'), 'strlen'));
    print($Lol.'Scanning '.printableText($targetPath, TRUE).' with '.implode(' & ', $scannerNames).'.'.$Lol.$Lol);
    $walkCompleted = walkScanTarget($targetPath, $scannerNames);
    // / What the scan staged is taken away whether or not it reached its end, & a scan folder that will not go is said.
    list ($treeWasRemoved, $removalNotice) = removeTreeWithoutFollowing($ScanStageDir);
    if (!$treeWasRemoved) warningEntry('What a scan read into '.$ScanStageDir.' could not be removed. '.$removalNotice);
    list ($treeWasRemoved, $removalNotice) = removeTreeWithoutFollowing($ScanScratchDir);
    $CommandStatus = scanExitStatus($ScanTally, $walkCompleted);
    // / A scan that set a scanner aside says how many files the scanners that were left judged without it.
    if ((int)$ScanTally['Partial'] > 0) $fewerSentence = ' Fewer scanners than were asked for judged '.$ScanTally['Partial'].' of them.';
    if ($WriteScanReports) list ($reportWasWritten, $reportPath) = writeScanReport($targetPath, $scannerNames, $ScanStartedAt, $CommandStatus);
    // / The scan writes down that it ended before the lock is given up, so nothing ever reads a scan as running that is not.
    // / One that cannot is read afterwards as a scan that was killed, which is wrong, so it says what an administrator will be shown.
    list ($stateWasSaved, $stateNotice) = saveScanState('finished', $CommandStatus, $reportPath);
    if (!$stateWasSaved) warningEntry('The scan '.$ScanIdentifier.' ended with status '.$CommandStatus.' & could not write that down, so --app-scan-status will say it ended without finishing. '.$stateNotice);
    list ($fileWasRemoved, $removalNotice) = removeFileWithoutFollowing($ScanStopFile);
    $signalsAreSet = watchForScanSignals(FALSE);
    $summaryWasPrinted = printScanSummary($reportPath);
    logEntry('A scan of '.printableText($targetPath, TRUE).' ended with status '.$CommandStatus.'. It read '.$ScanTally['Read'].' file(s) & found '.$ScanTally['Infected'].' infected, '.$ScanTally['Suspicious'].' suspicious & '.$ScanTally['Incomplete'].' it could not read in full.'.$fewerSentence.($ScanStopReason !== '' ? ' '.$ScanStopReason : ''));
    $endWasNoted = noteEvent(array('Source' => 'scan', 'Kind' => 'scan.finished', 'Category' => 1, 'Severity' => ($CommandStatus === 3 ? 'medium' : ($CommandStatus === 1 ? 'low' : 'info')), 'Summary' => 'A scan of '.printableText($targetPath, TRUE).' ended with status '.$CommandStatus.'. It read '.$ScanTally['Read'].' file(s) & found '.$ScanTally['Infected'].' infected, '.$ScanTally['Suspicious'].' suspicious & '.$ScanTally['Incomplete'].' it could not read in full.'.$fewerSentence, 'Subject' => array_merge(eventPathFields($targetPath), array('ScanId' => (string)$ScanIdentifier)), 'Detail' => array('Status' => (int)$CommandStatus, 'Tally' => $ScanTally, 'StopReason' => (string)$ScanStopReason, 'Report' => (string)$reportPath))); }
  if (is_resource($lockHandle)) {
    @flock($lockHandle, LOCK_UN);
    @fclose($lockHandle); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scanMayStart, $anotherScanRuns, $walkCompleted, $recordIsReset, $reportWasWritten, $summaryWasPrinted, $treeWasRemoved, $stateWasSaved, $fileWasRemoved, $signalsAreSet, $failureWasNoted, $startWasNoted, $endWasNoted, $coverageWasGathered, $coverageIsWhole, $prepareNotice, $reportPath, $removalNotice, $stateNotice, $fewerSentence, $coverageRows, $coverageNotes, $lockHandle, $targetPath, $scannerNames, $workerIdentifier);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to start a scan in the background, for --app-scan with --detach.
// / Accepts the path & the scanner the operator named, in that order. Returns the exit status, 0 where the scan is known to have begun & 2 where it is not.
// / Whatever a scan in the foreground refuses is refused here first, while the operator is still at the terminal.
// / What to scan is written into a job in the scan folder, which only root can open. The worker is handed the name of the job & nothing else,
// / because a command line is read by every account & a path names files.
// / The Engine's startApplicationWorker() starts the worker. This then waits, for $ScanStartWait seconds at most, to see the scan write down that it began.
// / A scan that has not said so by then is not reported as started. A job is taken by whoever removes it, so a job this removes can never be run,
// / & a job that is already gone was taken by the worker, whose own log says what became of it.
// / A scan that could not be started here is an event, as one that could not start in the foreground is.
function startDetachedScan($scanTarget, $requestedScanner) {
  // / Set variables.
  global $ScanWorkLoc, $ScanStartWait, $LogFile, $DirSep, $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $targetIsUsable = $scannersAreResolved = $scannerIsSanitized = $folderIsPrivate = $stateWasRead = $scanIsRunning = $jobWasWritten = $workerWasStarted = $jobWasRemoved = $jobWasWithdrawn = $workerReported = $failureWasNoted = FALSE;
  $targetPath = $targetNotice = $scannerNotice = $folderNotice = $jobIdentifier = $jobPath = $jobText = $writeNotice = $startNotice = $removalNotice = $failureNotice = $shownTarget = $entryPoint = '';
  $scannerNames = $scanState = array();
  $waitedQuarters = 0;
  list ($requestedScanner, $scannerIsSanitized) = sanitize((string)$requestedScanner, TRUE);
  list ($targetIsUsable, $targetPath, $targetNotice) = resolveScanTarget($scanTarget);
  list ($scannersAreResolved, $scannerNames, $scannerNotice) = resolveScanners($requestedScanner);
  list ($folderIsPrivate, $folderNotice) = claimPrivateFolder($ScanWorkLoc);
  if ($folderIsPrivate) list ($stateWasRead, $scanState, $scanIsRunning) = readScanState();
  $shownTarget = printableText($targetPath, TRUE);
  $entryPoint = engineApplicationEntryPoint();
  if (!$targetIsUsable) print($Lol.$targetNotice.$Lol.$Lol.'  php '.$entryPoint.' --app-scan PATH [SCANNER] [--detach]'.$Lol.$Lol);
  else if (!$scannersAreResolved) print($Lol.$scannerNotice.$Lol.$Lol);
  else if (!$folderIsPrivate) {
    errorEntry('A scan could not start! '.$folderNotice, 50000, FALSE);
    $failureWasNoted = noteScanFailure($targetPath, $folderNotice, TRUE);
    print($Lol.'The scan could not start. '.$folderNotice.$Lol.$Lol.'  sudo php '.$entryPoint.' -fp    Makes the folders a scan works in & gives each to root.'.$Lol.$Lol); }
  else if ($scanIsRunning) {
    warningEntry('A scan of '.$shownTarget.' was refused, because another scan is running.');
    print($Lol.'The scan could not start. Another scan is running, & one scan runs at a time.'.$Lol.$Lol); }
  else {
    $jobIdentifier = date('Ymd-His').'-'.bin2hex(random_bytes(6));
    $jobPath = $ScanWorkLoc.$DirSep.'job-'.$jobIdentifier.'.json';
    $jobText = (string)json_encode(array('Id' => $jobIdentifier, 'TargetEncoded' => base64_encode($targetPath), 'Scanner' => (string)$requestedScanner));
    list ($jobWasWritten, $writeNotice) = writeFileWithoutFollowing($jobPath, $jobText.PHP_EOL, 0600);
    if ($jobWasWritten) list ($workerWasStarted, $startNotice) = startApplicationWorker('--app-scan-worker', $jobIdentifier);
    if (!$workerWasStarted) {
      $failureNotice = $jobWasWritten ? $startNotice : $writeNotice;
      list ($jobWasRemoved, $removalNotice) = removeFileWithoutFollowing($jobPath);
      errorEntry('A scan could not be started in the background! '.$failureNotice, 50004, FALSE);
      $failureWasNoted = noteScanFailure($targetPath, $failureNotice, TRUE);
      print($Lol.'The scan could not be started in the background. '.$failureNotice.$Lol.$Lol); }
    else {
      for ($waitedQuarters = 0; $waitedQuarters < max(1, (int)$ScanStartWait) * 4 && !$workerReported; $waitedQuarters++) {
        usleep(250000);
        list ($stateWasRead, $scanState, $scanIsRunning) = readScanState();
        $workerReported = ($stateWasRead && $scanState['Id'] === $jobIdentifier); }
      // / The scan folder is root's alone, which claimPrivateFolder() decided above, so the job is removed by its name.
      // / Only one removal of a name succeeds, so this tells a job that was never taken from one the worker took.
      clearstatcache(TRUE, $jobPath);
      if (!$workerReported) $jobWasWithdrawn = @unlink($jobPath);
      if ($workerReported) {
        $CommandStatus = 0;
        logEntry('A scan of '.$shownTarget.' was started in the background, as '.$jobIdentifier.'.');
        print($Lol.'The scan '.$jobIdentifier.' of '.$shownTarget.' was started in the background.'.$Lol);
        if ($scanState['Phase'] === 'finished') print('It has already ended, with status '.$scanState['ExitStatus'].'.'.$Lol);
        print('Its log is '.printableText($scanState['LogFile'], TRUE).$Lol);
        print($Lol.'  php '.$entryPoint.' --app-scan-status    Says how far it is.'.$Lol.'  php '.$entryPoint.' --app-scan-stop      Stops it.'.$Lol.$Lol); }
      else if ($jobWasWithdrawn) {
        errorEntry('A scan could not be started in the background! The worker did not take its job within '.max(1, (int)$ScanStartWait).' seconds, so the job was withdrawn & nothing will be scanned.', 50004, FALSE);
        $failureWasNoted = noteScanFailure($targetPath, 'The worker did not take its job within '.max(1, (int)$ScanStartWait).' seconds, so the job was withdrawn & nothing will be scanned.', TRUE);
        print($Lol.'The scan could not be started in the background. The worker did not take its job within '.max(1, (int)$ScanStartWait).' seconds.'.$Lol.'The job was withdrawn, so nothing will be scanned.'.$Lol.$Lol); }
      else {
        warningEntry('A scan of '.$shownTarget.' was handed to a worker as '.$jobIdentifier.', & the worker did not begin it. The log of the worker says why.');
        print($Lol.'The scan was not begun. The worker took its job & did not begin the scan within '.max(1, (int)$ScanStartWait).' seconds.'.$Lol);
        if ($scanIsRunning) print('The scan '.$scanState['Id'].' is running, & one scan runs at a time.'.$Lol);
        print('The log of the worker says why. It is named Worker-'.$jobIdentifier.', in '.printableText(dirname((string)$LogFile), TRUE).$Lol.$Lol); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $targetIsUsable, $scannersAreResolved, $scannerIsSanitized, $folderIsPrivate, $stateWasRead, $scanIsRunning, $jobWasWritten, $workerWasStarted, $jobWasRemoved, $jobWasWithdrawn, $workerReported, $failureWasNoted, $targetPath, $targetNotice, $scannerNotice, $folderNotice, $jobIdentifier, $jobPath, $jobText, $writeNotice, $startNotice, $removalNotice, $failureNotice, $shownTarget, $entryPoint, $scannerNames, $scanState, $waitedQuarters, $scanTarget, $requestedScanner);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run a scan as a worker, for the --app-scan-worker a scan in the background is started as.
// / Accepts the name of the job. Returns the exit status of the scan, or 2 where there was no job to take.
// / Nobody types this. startDetachedScan() writes a job, & this reads it & then takes it by removing it.
// / Only one removal of a name succeeds. So a second worker for one job takes nothing & scans nothing, & neither does a worker whose job was withdrawn.
// / The path in a job was resolved before the job was written, so it is examined again here & is not resolved again.
// / A job is believed only in a scan folder that is root's alone, which claimPrivateFolder() decides, & that is also why it may be removed by its name.
function runScanWorker($workerIdentifier) {
  // / Set variables.
  global $ScanWorkLoc, $DirSep, $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $idIsSanitized = $folderIsPrivate = $jobWasRead = $jobWasTaken = $targetIsUsable = $scannersAreResolved = FALSE;
  $folderNotice = $jobPath = $jobText = $readNotice = $targetPath = $targetNotice = $scannerNotice = '';
  $scanJob = NULL;
  $scannerNames = array();
  list ($workerIdentifier, $idIsSanitized) = sanitize((string)$workerIdentifier, TRUE);
  $jobPath = $ScanWorkLoc.$DirSep.'job-'.$workerIdentifier.'.json';
  list ($folderIsPrivate, $folderNotice) = claimPrivateFolder($ScanWorkLoc);
  if ($folderIsPrivate && scanIdentifierIsValid($workerIdentifier)) list ($jobWasRead, $jobText, $readNotice) = readFileWithoutFollowing($jobPath, 65536);
  if ($jobWasRead) $jobWasTaken = @unlink($jobPath);
  if ($jobWasTaken) $scanJob = json_decode((string)$jobText, TRUE);
  if (is_array($scanJob) && ($scanJob['Id'] ?? '') === $workerIdentifier && is_string($scanJob['TargetEncoded'] ?? NULL) && is_string($scanJob['Scanner'] ?? NULL)) {
    $targetPath = (string)base64_decode($scanJob['TargetEncoded'], TRUE);
    list ($targetIsUsable, $targetNotice) = examineScanTarget($targetPath);
    list ($scannersAreResolved, $scannerNames, $scannerNotice) = resolveScanners($scanJob['Scanner']); }
  if ($targetPath === '') {
    warningEntry('A worker was started for a scan & found no job to take, so nothing was scanned.');
    print($Lol.'There is no such job. A scan is started in the background with  --app-scan PATH --detach .'.$Lol.$Lol); }
  else if (!$targetIsUsable or !$scannersAreResolved) errorEntry('A scan could not start! '.($targetIsUsable ? $scannerNotice : $targetNotice), 50000, FALSE);
  else $CommandStatus = performScan($targetPath, $scannerNames, $workerIdentifier);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $idIsSanitized, $folderIsPrivate, $folderNotice, $jobWasRead, $jobWasTaken, $targetIsUsable, $scannersAreResolved, $jobPath, $jobText, $readNotice, $targetPath, $targetNotice, $scannerNotice, $scanJob, $scannerNames, $workerIdentifier);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-scan-status, which says whether a scan is running & how far it is.
// / Accepts nothing. Returns the exit status, 0 where it could answer & 2 where it could not.
// / It reads what the scan wrote down. A scan writes when it begins, about every five seconds while it reads, & when it ends.
// / A scan whose process is gone, & that never wrote down that it ended, was killed or failed. It is said to have ended without finishing.
function runScanStatusCommand() {
  // / Set variables.
  global $ScanWorkLoc, $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $folderIsPrivate = $stateWasRead = $scanIsRunning = FALSE;
  $folderNotice = $rowLabel = $rowText = '';
  $scanState = $stateTally = $statusRows = array();
  list ($folderIsPrivate, $folderNotice) = claimPrivateFolder($ScanWorkLoc);
  if ($folderIsPrivate) list ($stateWasRead, $scanState, $scanIsRunning) = readScanState();
  if (!$folderIsPrivate) print($Lol.'The scan folder cannot be trusted, so nothing in it was read. '.$folderNotice.$Lol.$Lol);
  else if (!$stateWasRead) {
    $CommandStatus = 0;
    print($Lol.'No scan is running, & none has left a record here.'.$Lol.$Lol); }
  else {
    $CommandStatus = 0;
    $stateTally = $scanState['Tally'];
    if ($scanIsRunning) print($Lol.'The scan '.$scanState['Id'].' is running'.($scanState['Detached'] ? ', in the background' : '').'.'.$Lol.$Lol);
    else if ($scanState['Phase'] === 'finished') print($Lol.'No scan is running. The last one, '.$scanState['Id'].', ended with status '.$scanState['ExitStatus'].'.'.$Lol.$Lol);
    else print($Lol.'No scan is running. The last one, '.$scanState['Id'].', ended without finishing & wrote no report.'.$Lol.$Lol);
    $statusRows = array(
      'Scanned' => printableText((string)base64_decode($scanState['TargetEncoded'], TRUE), TRUE),
      'Scanners' => printableText(implode(' & ', array_map('strval', $scanState['Scanners'])), TRUE),
      'Started' => date('F j, Y, g:i a', $scanState['StartedAt']),
      ($scanIsRunning ? 'Last wrote' : ($scanState['Phase'] === 'finished' ? 'Ended' : 'Last wrote')) => date('F j, Y, g:i:s a', $scanState['UpdatedAt']),
      'Files read' => (string)(int)($stateTally['Read'] ?? 0),
      'Infected' => (string)(int)($stateTally['Infected'] ?? 0),
      'Suspicious' => (string)(int)($stateTally['Suspicious'] ?? 0),
      'Quarantined' => (string)(int)($stateTally['Quarantined'] ?? 0),
      'Not read in full' => (string)(int)($stateTally['Incomplete'] ?? 0),
      'Judged by fewer scanners' => (string)(int)($stateTally['Partial'] ?? 0),
      'Log' => printableText($scanState['LogFile'], TRUE));
    if ($scanState['ReportPath'] !== '') $statusRows['Report'] = printableText($scanState['ReportPath'], TRUE);
    if ($scanIsRunning) $statusRows['Process'] = (string)$scanState['Pid'];
    foreach ($statusRows as $rowLabel => $rowText) print('  '.str_pad((string)$rowLabel, 28).$rowText.$Lol);
    if ($scanState['StopReason'] !== '') print($Lol.printableText($scanState['StopReason'], TRUE).$Lol);
    print($Lol); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderIsPrivate, $stateWasRead, $scanIsRunning, $folderNotice, $rowLabel, $rowText, $scanState, $stateTally, $statusRows);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-scan-stop, which asks the scan that is running to stop.
// / Accepts the identifier of the scan, which may be empty & then means whichever is running.
// / Returns the exit status, 0 where no scan is running once it returns, 1 where the scan is still running & 2 where the command could not run as it was given.
// / Root asks & the scan stops itself, between two files or two runs of a scanner, so it still writes its report & removes what it staged.
// / Nothing is signalled. A scan that is inside a scanner stops when that scanner returns, & a scanner is bounded by its own limits.
// / This waits for $ScanStopWait seconds at most to see the scan end, & says so where it has not.
// / An identifier that names another scan than the one running stops nothing, so a command typed late does not stop the next scan.
function runScanStopCommand($scanIdentifier) {
  // / Set variables.
  global $ScanWorkLoc, $ScanStopFile, $ScanStopWait, $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $idIsSanitized = $folderIsPrivate = $stateWasRead = $scanIsRunning = $stopWasWritten = FALSE;
  $folderNotice = $writeNotice = $runningIdentifier = '';
  $scanState = array();
  $waitedQuarters = 0;
  list ($scanIdentifier, $idIsSanitized) = sanitize((string)$scanIdentifier, TRUE);
  list ($folderIsPrivate, $folderNotice) = claimPrivateFolder($ScanWorkLoc);
  if ($folderIsPrivate) list ($stateWasRead, $scanState, $scanIsRunning) = readScanState();
  if ($scanIsRunning) $runningIdentifier = (string)$scanState['Id'];
  if (!$folderIsPrivate) print($Lol.'The scan folder cannot be trusted, so nothing was asked to stop. '.$folderNotice.$Lol.$Lol);
  else if (!$scanIsRunning) {
    $CommandStatus = 0;
    print($Lol.'No scan is running.'.$Lol.$Lol); }
  else if ((string)$scanIdentifier !== '' && (string)$scanIdentifier !== $runningIdentifier) print($Lol.'The scan that is running is '.$runningIdentifier.', & not '.printableText($scanIdentifier, TRUE).'. Nothing was asked to stop.'.$Lol.$Lol);
  else {
    list ($stopWasWritten, $writeNotice) = writeFileWithoutFollowing($ScanStopFile, $runningIdentifier.PHP_EOL, 0600);
    if (!$stopWasWritten) print($Lol.'The scan could not be asked to stop. '.$writeNotice.$Lol.$Lol);
    else {
      warningEntry('The scan '.$runningIdentifier.' was asked to stop.');
      print($Lol.'The scan '.$runningIdentifier.' was asked to stop.'.$Lol);
      for ($waitedQuarters = 0; $waitedQuarters < max(1, (int)$ScanStopWait) * 4 && $scanIsRunning; $waitedQuarters++) {
        usleep(250000);
        list ($stateWasRead, $scanState, $scanIsRunning) = readScanState(); }
      $CommandStatus = $scanIsRunning ? 1 : 0;
      if ($scanIsRunning) print('It is still running a scanner, & stops when that returns. Its process is '.$scanState['Pid'].'.'.$Lol.$Lol);
      else if ($stateWasRead && $scanState['Id'] === $runningIdentifier && $scanState['Phase'] === 'finished') print('It has stopped, with status '.$scanState['ExitStatus'].'.'.($scanState['ReportPath'] !== '' ? ' Its report is '.printableText($scanState['ReportPath'], TRUE) : '').$Lol.$Lol);
      else print('It is no longer running.'.$Lol.$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $idIsSanitized, $folderIsPrivate, $stateWasRead, $scanIsRunning, $stopWasWritten, $folderNotice, $writeNotice, $runningIdentifier, $scanState, $waitedQuarters, $scanIdentifier);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-scan-scheduled, which scans every path --Scheduled Scan Paths-- names, from v0.0.7.
// / Accepts what was typed after the command, which must be nothing. Returns the exit status.
// /   0  Every path was scanned, everything in each was read & nothing was found.
// /   1  Something infected or suspicious was found in one of them, whatever was done with it.
// /   2  Nothing was scanned. No path is set, no scanner could be chosen, no path could be scanned, or another scan was running.
// /   3  Nothing was found, & a path was not scanned, or not everything in one was read in full & judged by every scanner asked for.
// / They are the four of --app-scan, said of the whole run, so a threat outranks a path that was not read.
// / systemd runs this from the timer the Engine's Setup Core writes for it, & root runs it by hand to see what the timer will do.
// / Each path is scanned in turn by performScan(), in the foreground, with the scanner a scan that names none runs.
// / So each is a scan like any other, with an identifier, events & a report of its own, & --app-scan-status shows the one that is running.
// / A scan that was stopped, by a signal or by --app-scan-stop, ends the run with it, & a path that was not reached is counted as not scanned.
// / So stopping the unit, or the scan, stops the schedule & not one path of it. A scan that stopped itself does not end the run.
// / A scanner is chosen once, for every path, & only once there is a path to scan.
// / An entry of the setting that cannot be scanned is counted as a path that was asked for & not scanned, so a path that was mistyped is never called clean.
// / How the run went is written down for --app-coverage, & is one event, schedule.finished. Neither is waited on, & the status is the same without them.
function runScheduledScanCommand($typedValue) {
  // / Set variables.
  global $ScanSignalReceived, $ScanWasToldToStop, $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $pathsWereRead = $scannersAreResolved = $targetIsUsable = $runWasEnded = $recordWasSaved = $eventWasNoted = FALSE;
  $scanPaths = $pathNotices = $scannerNames = array();
  $scanPath = $pathNotice = $scannerNotice = $targetPath = $targetNotice = $saveNotice = $entryPoint = $runSentence = $nothingReason = $stoppedSentence = '';
  $startedAt = $scanStatus = $pathsAsked = $pathsScanned = $pathsWithFindings = $pathsNotReadInFull = 0;
  $entryPoint = engineApplicationEntryPoint();
  $startedAt = time();
  if (trim((string)$typedValue) !== '') {
    warningEntry('The command --app-scan-scheduled was refused, because it takes no value & one was typed.');
    print($Lol.'--app-scan-scheduled takes no value. It scans what --Scheduled Scan Paths-- in config.php names.'.$Lol.$Lol.'  php '.$entryPoint.' --app-scan-scheduled'.$Lol.$Lol); }
  else {
    list ($pathsWereRead, $scanPaths, $pathNotices) = scheduledScanPaths();
    $pathsAsked = count($scanPaths) + count($pathNotices);
    foreach ($pathNotices as $pathNotice) {
      warningEntry('The scan on a schedule was not given every path it was asked for. '.$pathNotice);
      // / A notice holds its entry cut to length already, so it is made fit to print here & is not cut a second time.
      print($Lol.printableText((string)$pathNotice, FALSE).$Lol); }
    if (!$pathsWereRead) $nothingReason = '--Scheduled Scan Paths-- in config.php is not text.';
    else if ($pathsAsked === 0) $nothingReason = 'No path is set in --Scheduled Scan Paths-- in config.php.';
    else if (count($scanPaths) === 0) $nothingReason = '--Scheduled Scan Paths-- in config.php names nothing that can be scanned.';
    else {
      list ($scannersAreResolved, $scannerNames, $scannerNotice) = resolveScanners('');
      if (!$scannersAreResolved) $nothingReason = 'No scanner could be chosen. '.$scannerNotice;
      else {
        print($Lol.'Scanning '.count($scanPaths).' path(s) on the schedule.'.$Lol);
        foreach ($scanPaths as $scanPath) {
          list ($targetIsUsable, $targetPath, $targetNotice) = resolveScanTarget($scanPath);
          if (!$targetIsUsable) {
            warningEntry('The scan on a schedule passed over '.printableText((string)$scanPath, TRUE).'. '.$targetNotice);
            print($Lol.$targetNotice.$Lol);
            continue; }
          $scanStatus = performScan($targetPath, $scannerNames, '');
          if (in_array($scanStatus, array(0, 1, 3), TRUE)) $pathsScanned++;
          if ($scanStatus === 1) $pathsWithFindings++;
          if ($scanStatus === 3) $pathsNotReadInFull++;
          // / A signal that came after the scan last asked is still noted in $ScanSignalReceived, & the next scan would forget it as it began.
          if ($ScanWasToldToStop === TRUE or (int)$ScanSignalReceived !== 0) {
            $runWasEnded = TRUE;
            break; } }
        if ($pathsScanned === 0) $CommandStatus = 2;
        else if ($pathsWithFindings > 0) $CommandStatus = 1;
        else if ($pathsNotReadInFull > 0 or $pathsScanned < $pathsAsked) $CommandStatus = 3;
        else $CommandStatus = 0;
        if ($runWasEnded) $stoppedSentence = ' A scan of it was stopped, & the run ended there.';
        $runSentence = 'The scan on a schedule scanned '.$pathsScanned.' of '.$pathsAsked.' path(s) & ended with status '.$CommandStatus.'.'.$stoppedSentence; } }
    // / A run that scanned nothing, & one that could not call everything it was given clean, is a warning. One that did its work only narrates.
    if ($nothingReason !== '') {
      $runSentence = 'The scan on a schedule scanned nothing. '.$nothingReason;
      warningEntry('The scan on a schedule scanned nothing. '.$nothingReason); }
    else if ($CommandStatus === 2 or $CommandStatus === 3) warningEntry('The scan on a schedule scanned '.$pathsScanned.' of '.$pathsAsked.' path(s) & ended with status '.$CommandStatus.'.'.$stoppedSentence);
    else logEntry($runSentence);
    print($Lol.$runSentence.$Lol);
    if ($pathsAsked === 0 or !$pathsWereRead) print($Lol.'  sudo php '.$entryPoint.' --config    Sets --Scheduled Scan Paths--, where  \'/home, /var/www\'  names two paths.'.$Lol);
    print($Lol);
    list ($recordWasSaved, $saveNotice) = saveScheduleRecord($startedAt, $CommandStatus, $pathsAsked, $pathsScanned);
    if (!$recordWasSaved) warningEntry('How the scan on a schedule went could not be written down, so --app-coverage will not say when it last ran. '.$saveNotice);
    $eventWasNoted = noteEvent(array('Source' => 'schedule', 'Kind' => 'schedule.finished', 'Category' => 1, 'Severity' => ($CommandStatus === 0 ? 'info' : ($CommandStatus === 1 ? 'low' : 'medium')), 'Summary' => $runSentence, 'Detail' => array('ExitStatus' => $CommandStatus, 'PathsAsked' => $pathsAsked, 'PathsScanned' => $pathsScanned, 'PathsWithFindings' => $pathsWithFindings, 'PathsNotReadInFull' => $pathsNotReadInFull, 'Stopped' => $runWasEnded))); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pathsWereRead, $scannersAreResolved, $targetIsUsable, $runWasEnded, $recordWasSaved, $eventWasNoted, $scanPaths, $pathNotices, $scannerNames, $scanPath, $pathNotice, $scannerNotice, $targetPath, $targetNotice, $saveNotice, $entryPoint, $runSentence, $nothingReason, $stoppedSentence, $startedAt, $scanStatus, $pathsAsked, $pathsScanned, $pathsWithFindings, $pathsNotReadInFull, $typedValue);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-quarantine, which lists what is quarantined or shows one quarantined file.
// / Accepts an identifier, which may be empty. Returns the exit status, 0 where it could answer & 2 where it could not.
// / With no identifier every quarantined file is listed, oldest first, & whatever else is in the folder is named rather than passed over.
// / With one, everything the record holds is shown, which is what a person needs to decide between putting a file back & removing it.
function runQuarantineCommand($quarantineId) {
  // / Set variables.
  global $QuarantineLoc, $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $pipelineIsReady = $operationSucceeded = $idIsSanitized = FALSE;
  $entryPointName = $operationNotice = $recordLine = $unknownEntry = '';
  $operationResult = $quarantineRecord = array();
  list ($quarantineId, $idIsSanitized) = sanitize((string)$quarantineId, TRUE);
  list ($pipelineIsReady, $entryPointName) = loadPipelineCore('Quarantine');
  if (!$pipelineIsReady) print($Lol.'The Quarantine pipeline could not be loaded. Run -v to see why.'.$Lol.$Lol);
  else if ((string)$quarantineId === '') {
    list ($operationSucceeded, $operationResult, $operationNotice) = $entryPointName('list', $QuarantineLoc, array());
    if (!$operationSucceeded) print($Lol.'The quarantine holds nothing yet, or cannot be read. '.$operationNotice.$Lol.$Lol);
    else {
      $CommandStatus = 0;
      print($Lol.'Quarantine at '.$QuarantineLoc.$Lol.$Lol);
      foreach ((array)$operationResult['Records'] as $quarantineRecord) print('  '.$quarantineRecord['Id'].'  '.str_pad((string)($quarantineRecord['Details']['Verdict'] ?? ''), 11).date('Y-m-d H:i', (int)($quarantineRecord['QuarantinedAt'] ?? 0)).'  '.$quarantineRecord['OriginalPath'].$Lol);
      foreach ((array)$operationResult['Unknown'] as $unknownEntry) print('  '.str_pad('Unknown', 30).$unknownEntry.'  is not a quarantined file with a record.'.$Lol);
      print($Lol.'  '.count((array)$operationResult['Records']).' file(s) are quarantined.'.$Lol);
      print($Lol.'  php '.engineApplicationEntryPoint().' --app-quarantine ID          Show everything known about one.'.$Lol);
      print('  php '.engineApplicationEntryPoint().' --app-restore ID [FOLDER]    Put one back.'.$Lol);
      print('  php '.engineApplicationEntryPoint().' --app-purge ID               Remove one for good.'.$Lol.$Lol); } }
  else {
    list ($operationSucceeded, $quarantineRecord, $operationNotice) = $entryPointName('read', $QuarantineLoc, array('Id' => (string)$quarantineId));
    if (!$operationSucceeded) print($Lol.$operationNotice.$Lol.$Lol);
    else {
      $CommandStatus = 0;
      print($Lol.'Quarantined file '.$quarantineRecord['Id'].$Lol.$Lol);
      print('  '.str_pad('Came from', 28).$quarantineRecord['OriginalPath'].$Lol);
      print('  '.str_pad('Quarantined', 28).date('Y-m-d H:i:s', (int)($quarantineRecord['QuarantinedAt'] ?? 0)).', '.((string)($quarantineRecord['Method'] ?? '') === 'copied' ? 'as a copy' : 'by moving it').$Lol);
      print('  '.str_pad('Verdict', 28).printableText((string)($quarantineRecord['Details']['Verdict'] ?? 'not recorded'), TRUE).$Lol);
      foreach ((array)($quarantineRecord['Details']['Lines'] ?? array()) as $recordLine) print('  '.str_repeat(' ', 28).printableText($recordLine, TRUE).$Lol);
      print('  '.str_pad('Owner, group & mode', 28).(int)$quarantineRecord['Owner'].', '.(int)$quarantineRecord['Group'].' & '.sprintf('%04o', (int)$quarantineRecord['Mode']).$Lol);
      print('  '.str_pad('Size', 28).(int)$quarantineRecord['Size'].' bytes'.$Lol);
      print('  '.str_pad('SHA-256', 28).$quarantineRecord['Sha256'].$Lol);
      print('  '.str_pad('Kept at', 28).$quarantineRecord['StoredPath'].($quarantineRecord['StoredExists'] ? '' : ', which is missing').$Lol.$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineIsReady, $operationSucceeded, $idIsSanitized, $entryPointName, $operationNotice, $recordLine, $unknownEntry, $operationResult, $quarantineRecord, $quarantineId);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-restore, which puts a quarantined file back.
// / Accepts the identifier & the folder to put it in, which may be empty, in that order. Returns the exit status, 0 where the file is back & 1 where it is not.
// / An empty folder means the folder the file came from. A folder that is named is sanitized by the kernel's sanitizePath(), must exist, & is resolved once, here.
// / Putting a file back is logged as a warning, because a file a scanner called infected is in use again & an administrator should know who chose that.
// / It is an event for the same reason.
function runRestoreCommand($quarantineId, $destinationFolder) {
  // / Set variables.
  global $QuarantineLoc, $Lol, $EnableMemoryProtection;
  $CommandStatus = 1;
  $pipelineIsReady = $fileWasRestored = $idIsSanitized = $folderIsSanitized = $eventWasNoted = FALSE;
  $entryPointName = $restoredPath = $restoreNotice = $resolvedFolder = '';
  list ($quarantineId, $idIsSanitized) = sanitize((string)$quarantineId, TRUE);
  list ($destinationFolder, $folderIsSanitized) = sanitizePath($destinationFolder, FALSE);
  if (trim($destinationFolder) !== '') $resolvedFolder = (string)@realpath($destinationFolder);
  list ($pipelineIsReady, $entryPointName) = loadPipelineCore('Quarantine');
  if ((string)$quarantineId === '') {
    $CommandStatus = 2;
    print($Lol.'Name the quarantined file to put back.'.$Lol.$Lol.'  php '.engineApplicationEntryPoint().' --app-restore ID [FOLDER]'.$Lol.$Lol); }
  else if (!$folderIsSanitized) {
    $CommandStatus = 2;
    print($Lol.'That folder was refused. A path holds no control character, names no stream such as phar://, & is no longer than PHP opens.'.$Lol.$Lol); }
  else if (trim($destinationFolder) !== '' && ($resolvedFolder === '' or !is_dir($resolvedFolder))) {
    $CommandStatus = 2;
    print($Lol.printableText($destinationFolder, TRUE).' is not a folder.'.$Lol.$Lol); }
  else if (!$pipelineIsReady) print($Lol.'The Quarantine pipeline could not be loaded. Run -v to see why.'.$Lol.$Lol);
  else {
    list ($fileWasRestored, $restoredPath, $restoreNotice) = $entryPointName('restore', $QuarantineLoc, array('Id' => (string)$quarantineId, 'Folder' => $resolvedFolder));
    if ($fileWasRestored) {
      $CommandStatus = 0;
      warningEntry(rtrim('The quarantined file '.$quarantineId.' was put back at '.printableText($restoredPath, TRUE).'. '.printableText($restoreNotice, TRUE)));
      $eventWasNoted = noteEvent(array('Source' => 'quarantine', 'Kind' => 'quarantine.restored', 'Category' => 1, 'Severity' => 'medium', 'Summary' => 'The quarantined file '.$quarantineId.' was put back at '.printableText($restoredPath, TRUE).'.', 'Subject' => array_merge(eventPathFields($restoredPath), array('QuarantineId' => (string)$quarantineId)), 'Detail' => array('Notice' => (string)$restoreNotice)));
      print($Lol.'Put back at '.printableText($restoredPath, TRUE).$Lol.($restoreNotice !== '' ? $Lol.printableText($restoreNotice, TRUE).$Lol : '').$Lol); }
    else print($Lol.printableText($restoreNotice, TRUE).$Lol.$Lol); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineIsReady, $fileWasRestored, $idIsSanitized, $folderIsSanitized, $eventWasNoted, $entryPointName, $restoredPath, $restoreNotice, $resolvedFolder, $quarantineId, $destinationFolder);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-purge, which removes a quarantined file for good.
// / Accepts the identifier & whether the operator confirmed in advance, in that order. Returns the exit status, 0 where it is gone & 1 where it is not.
// / It is the one command of this application that cannot be undone, so the Engine's confirmDestructiveAction() asks first, & -y answers in advance.
// / The record is read first, so the question names the file, & a file whose record cannot be read is still named by its identifier.
// / A file removed for good is an event, which names where the file came from where its record could be read.
function runPurgeCommand($quarantineId, $actionIsConfirmed) {
  // / Set variables.
  global $QuarantineLoc, $Lol, $EnableMemoryProtection;
  $CommandStatus = 1;
  $pipelineIsReady = $recordWasRead = $fileWasPurged = $purgeIsConfirmed = $idIsSanitized = $eventWasNoted = FALSE;
  $entryPointName = $recordNotice = $purgeNotice = $purgeResult = $shownName = '';
  $quarantineRecord = array();
  list ($quarantineId, $idIsSanitized) = sanitize((string)$quarantineId, TRUE);
  list ($pipelineIsReady, $entryPointName) = loadPipelineCore('Quarantine');
  if ((string)$quarantineId === '') {
    $CommandStatus = 2;
    print($Lol.'Name the quarantined file to remove.'.$Lol.$Lol.'  php '.engineApplicationEntryPoint().' --app-purge ID'.$Lol.$Lol); }
  else if (!$pipelineIsReady) print($Lol.'The Quarantine pipeline could not be loaded. Run -v to see why.'.$Lol.$Lol);
  else {
    list ($recordWasRead, $quarantineRecord, $recordNotice) = $entryPointName('read', $QuarantineLoc, array('Id' => (string)$quarantineId));
    $shownName = $recordWasRead ? (string)$quarantineRecord['OriginalPath'] : 'the file kept as '.printableText($quarantineId, TRUE);
    $purgeIsConfirmed = confirmDestructiveAction('This removes '.$shownName.' from the quarantine for good. It cannot be put back afterwards.', $actionIsConfirmed);
    if ($purgeIsConfirmed) list ($fileWasPurged, $purgeResult, $purgeNotice) = $entryPointName('purge', $QuarantineLoc, array('Id' => (string)$quarantineId));
    if ($fileWasPurged) {
      $CommandStatus = 0;
      warningEntry('The quarantined file '.$quarantineId.', which was '.$shownName.', was removed for good.');
      $eventWasNoted = noteEvent(array('Source' => 'quarantine', 'Kind' => 'quarantine.purged', 'Category' => 1, 'Severity' => 'low', 'Summary' => 'The quarantined file '.$quarantineId.', which was '.$shownName.', was removed for good.', 'Subject' => array_merge(($recordWasRead && isset($quarantineRecord['OriginalPathBytes'])) ? eventPathFields($quarantineRecord['OriginalPathBytes']) : array(), array('QuarantineId' => (string)$quarantineId)), 'Detail' => array()));
      print($Lol.'Removed.'.$Lol.$Lol); }
    else if ($purgeIsConfirmed) print($Lol.printableText($purgeNotice, TRUE).$Lol.$Lol); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineIsReady, $recordWasRead, $fileWasPurged, $purgeIsConfirmed, $idIsSanitized, $eventWasNoted, $entryPointName, $recordNotice, $purgeNotice, $purgeResult, $shownName, $quarantineRecord, $quarantineId, $actionIsConfirmed);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-events, which lists what the event record holds.
// / Accepts how many days to look back over & the least severity to show, either of which may be empty, in that order.
// / Returns the exit status, 0 where the record was read & 2 where it was not, or where what was typed was refused.
// / Days are a whole number from 1 to 3660, & 1 where none was typed. A severity is info, low, medium, high or critical, & info where none was typed.
// / A severity typed where the days go, with nothing after it, is the severity, so  --app-events high  is the last day.
// / Each value is sanitized, & a value sanitize() changed is refused rather than used as something else. It takes the dash from -3, which would then be 3.
// / The newest 500 events are shown, oldest first, & a line says so where more matched.
// / An identifier begins with the day & the time its event was kept, in UTC, so no other time is printed.
// / Everything shown goes through printableText() again, whatever the Event Core did to it before it was kept.
function runEventsCommand($daysBack, $minimumSeverity) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $coreIsReady = $daysAreSanitized = $severityIsSanitized = $valuesAreUsable = $eventsWereRead = FALSE;
  $coreState = $coreNotice = $typedDays = $typedSeverity = $cleanDays = $cleanSeverity = $daysText = $severityText = $eventNote = '';
  $shownEvents = $eventNotes = $shownEvent = array();
  $daysWanted = 1;
  $severityWanted = 'info';
  $typedDays = trim((string)$daysBack);
  $typedSeverity = strtolower(trim((string)$minimumSeverity));
  list ($cleanDays, $daysAreSanitized) = sanitize($typedDays, TRUE);
  list ($cleanSeverity, $severityIsSanitized) = sanitize($typedSeverity, TRUE);
  list ($coreIsReady, $coreState, $coreNotice) = loadEventCore();
  if (!$coreIsReady) print($Lol.'The event record cannot be read, because the Event Core is '.$coreState.'. '.$coreNotice.$Lol.$Lol.'  php '.engineApplicationEntryPoint().' -v    Says where the Event Core stands.'.$Lol.$Lol);
  else {
    if ($typedSeverity === '' && eventSeverityRank(strtolower($typedDays)) >= 0) $severityText = strtolower($typedDays);
    else {
      $daysText = $typedDays;
      $severityText = $typedSeverity; }
    $valuesAreUsable = ($daysAreSanitized && $severityIsSanitized && (string)$cleanDays === $typedDays && (string)$cleanSeverity === $typedSeverity);
    if ($valuesAreUsable && $daysText !== '' && (preg_match('/^[0-9]{1,4}$/D', $daysText) !== 1 or (int)$daysText < 1 or (int)$daysText > 3660)) $valuesAreUsable = FALSE;
    if ($valuesAreUsable && $severityText !== '' && eventSeverityRank($severityText) < 0) $valuesAreUsable = FALSE;
    if (!$valuesAreUsable) print($Lol.'What followed --app-events was refused.'.$Lol.$Lol.'  php '.engineApplicationEntryPoint().' --app-events [DAYS] [SEVERITY]'.$Lol.$Lol.'Days are a whole number from 1 to 3660, & a severity is info, low, medium, high or critical.'.$Lol.$Lol);
    else {
      if ($daysText !== '') $daysWanted = (int)$daysText;
      if ($severityText !== '') $severityWanted = $severityText;
      list ($eventsWereRead, $shownEvents, $eventNotes) = readEvents(time() - ($daysWanted * 86400), $severityWanted, 500);
      if ($eventsWereRead) $CommandStatus = 0;
      print($Lol.'Events of the last '.$daysWanted.' day(s), '.$severityWanted.' & above, oldest first. An identifier begins with the day & the time in UTC.'.$Lol.$Lol);
      foreach ($shownEvents as $shownEvent) print('  '.printableText((string)$shownEvent['Id'], FALSE).'  '.str_pad(printableText((string)$shownEvent['Severity'], FALSE), 10).str_pad(printableText((string)$shownEvent['Kind'], FALSE), 22).printableText((string)$shownEvent['Summary'], FALSE).$Lol);
      if ($eventsWereRead && empty($shownEvents)) print('  No event matched.'.$Lol);
      print($Lol.'  '.count($shownEvents).' event(s) are shown.'.$Lol);
      foreach ($eventNotes as $eventNote) print('  '.printableText((string)$eventNote, FALSE).$Lol);
      print($Lol.'  php '.engineApplicationEntryPoint().' --app-event ID    Show everything one event holds.'.$Lol.$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coreIsReady, $daysAreSanitized, $severityIsSanitized, $valuesAreUsable, $eventsWereRead, $coreState, $coreNotice, $typedDays, $typedSeverity, $cleanDays, $cleanSeverity, $daysText, $severityText, $eventNote, $shownEvents, $eventNotes, $shownEvent, $daysWanted, $severityWanted, $daysBack, $minimumSeverity);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-event, which shows everything one event holds.
// / Accepts the identifier of the event. Returns the exit status, 0 where the event was shown & 2 where it was not.
// / The identifier is sanitized, & one sanitize() changed is refused, because a changed identifier names another event or none.
// / The event is printed as JSON spread over lines, by the Event Core's eventLineOf(), so what is printed can be handed to another program.
// / An event the Event Core read back holds only text printableText() would not change, & JSON writes what is left outside ASCII as an escape.
function runEventCommand($eventIdentifier) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $coreIsReady = $identifierIsSanitized = $eventWasFound = FALSE;
  $coreState = $coreNotice = $typedIdentifier = $cleanIdentifier = '';
  $eventRecord = array();
  $typedIdentifier = trim((string)$eventIdentifier);
  list ($cleanIdentifier, $identifierIsSanitized) = sanitize($typedIdentifier, TRUE);
  list ($coreIsReady, $coreState, $coreNotice) = loadEventCore();
  if ($typedIdentifier === '') print($Lol.'Name the event to show.'.$Lol.$Lol.'  php '.engineApplicationEntryPoint().' --app-event ID'.$Lol.$Lol.'  php '.engineApplicationEntryPoint().' --app-events      Lists the events of the last day.'.$Lol.$Lol);
  else if (!$coreIsReady) print($Lol.'The event record cannot be read, because the Event Core is '.$coreState.'. '.$coreNotice.$Lol.$Lol.'  php '.engineApplicationEntryPoint().' -v    Says where the Event Core stands.'.$Lol.$Lol);
  else if (!$identifierIsSanitized or (string)$cleanIdentifier !== $typedIdentifier or !eventIdentifierIsValid($typedIdentifier)) print($Lol.printableText($typedIdentifier, TRUE).' is not the identifier of an event.'.$Lol.$Lol);
  else {
    list ($eventWasFound, $eventRecord) = findEvent($typedIdentifier);
    if (!$eventWasFound) print($Lol.'The event record holds no event '.$typedIdentifier.'.'.$Lol.$Lol);
    else {
      $CommandStatus = 0;
      print($Lol.eventLineOf($eventRecord, TRUE).$Lol.$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coreIsReady, $identifierIsSanitized, $eventWasFound, $coreState, $coreNotice, $typedIdentifier, $cleanIdentifier, $eventRecord, $eventIdentifier);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to print the parts gatherCoverage() listed, under the four things this application protects or serves.
// / Accepts the rows. Returns how many parts it printed.
// / The four things come in their order, & one no part works for is left out. A part this application has not placed,
// / or has placed under none of the four, is printed last, under Not placed.
// / A line is the part, its kind, where it stands, the version it reports & a note. A part that reports no version shows a dash.
// / A row is fit to print as it was made. It is made fit again here, so that nothing a row holds reaches a terminal as anything but text.
// / A row that is not whole is passed over & is not counted.
function printCoverageParts($coverageRows) {
  // / Set variables.
  global $ProtectionCategories, $Lol, $EnableMemoryProtection;
  $PartsPrinted = 0;
  $coverageRow = $categoryNames = $categoryRows = array();
  $categoryName = $rowVersion = '';
  $categoryNumber = $rowCategory = 0;
  $categoryNames = is_array($ProtectionCategories) ? $ProtectionCategories : array();
  unset($categoryNames[0]);
  $categoryNames[0] = 'Not placed';
  foreach ($categoryNames as $categoryNumber => $categoryName) {
    redeclare($categoryRows, array());
    foreach ((array)$coverageRows as $coverageRow) {
      if (!is_array($coverageRow) or !isset($coverageRow['Part'], $coverageRow['Kind'], $coverageRow['Category'], $coverageRow['State'], $coverageRow['Version'], $coverageRow['Note'])) continue;
      redeclare($rowCategory, isset($categoryNames[(int)$coverageRow['Category']]) ? (int)$coverageRow['Category'] : 0);
      if ($rowCategory === (int)$categoryNumber) $categoryRows[] = $coverageRow; }
    if (count($categoryRows) === 0) continue;
    print($Lol.'  '.printableText((string)$categoryName, TRUE).$Lol);
    foreach ($categoryRows as $coverageRow) {
      redeclare($rowVersion, ((string)$coverageRow['Version'] === '') ? '-' : (string)$coverageRow['Version']);
      print(rtrim('    '.str_pad(printableText((string)$coverageRow['Part'], TRUE), 15).' '.str_pad(printableText((string)$coverageRow['Kind'], TRUE), 9).' '.str_pad(printableText((string)$coverageRow['State'], TRUE), 9).' '.str_pad(printableText($rowVersion, TRUE), 9).' '.printableText((string)$coverageRow['Note'], TRUE)).$Lol);
      $PartsPrinted++; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coverageRow, $categoryNames, $categoryRows, $categoryName, $rowVersion, $categoryNumber, $rowCategory, $coverageRows);
  return $PartsPrinted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-coverage, which says which parts of this application are watching & which are not.
// / Accepts what was typed after the command, which must be nothing, & whether --probe was typed, in that order.
// / Returns the exit status: 0 where coverage is whole, 1 where it is not, 2 where the parts were not listed,
// / & 3 where nothing was found wanting & --probe could hand no scanner a file, because the lock that keeps two scans apart was held.
// / gatherCoverage() says what each state is & what whole means, & printCoverageParts() prints the parts.
// / With --probe every scanner that could be run is handed a file of this application's own, & every other pipeline is loaded.
// / The command takes no value, so one that was typed is refused. A value would otherwise be a --probe typed without its dashes, & nobody would be told.
// / Coverage that is not whole is a warning in the log as well, so that a command something else runs leaves it where an administrator looks.
// / So is a --probe that asked no scanner, because whether each can judge a file was the question & it was not answered.
function runCoverageCommand($typedValue, $probeWasAsked) {
  // / Set variables.
  global $EngineApplicationVersion, $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $coverageWasGathered = $coverageIsWhole = $scannersWereAsked = FALSE;
  $coverageRows = $coverageNotes = array();
  $coverageNote = $shortfallSentence = $notesText = $entryPoint = '';
  $partsPrinted = 0;
  $entryPoint = engineApplicationEntryPoint();
  if (trim((string)$typedValue) !== '') {
    warningEntry('The command --app-coverage was refused, because it takes no value & one was typed.');
    print($Lol.'--app-coverage takes no value, & --probe is its only flag.'.$Lol.$Lol.'  php '.$entryPoint.' --app-coverage [--probe]'.$Lol.$Lol); }
  else {
    list ($coverageWasGathered, $coverageIsWhole, $coverageRows, $coverageNotes, $scannersWereAsked) = gatherCoverage($probeWasAsked === TRUE);
    $notesText = printableText(implode(' ', array_map('strval', (array)$coverageNotes)), TRUE);
    if ($coverageWasGathered !== TRUE) {
      warningEntry('What is watching could not be said. '.$notesText);
      print($Lol.'What is watching could not be said. '.$notesText.$Lol.$Lol.'  php '.$entryPoint.' -v    Says what is installed & what was refused.'.$Lol.$Lol); }
    else {
      $CommandStatus = ($coverageIsWhole !== TRUE) ? 1 : (($probeWasAsked === TRUE && $scannersWereAsked !== TRUE) ? 3 : 0);
      $shortfallSentence = coverageShortfall($coverageRows);
      print($Lol.'What is watching, as HRProtect '.printableText((string)$EngineApplicationVersion, TRUE).' stands on this server.'.$Lol);
      $partsPrinted = printCoverageParts($coverageRows);
      if (count((array)$coverageNotes) > 0) print($Lol);
      foreach ((array)$coverageNotes as $coverageNote) print('  '.printableText((string)$coverageNote, TRUE).$Lol);
      if ($CommandStatus === 1) {
        print($Lol.rtrim('Coverage is not whole. '.$shortfallSentence).$Lol);
        warningEntry(rtrim('Coverage is not whole. '.trim($shortfallSentence.' '.$notesText))); }
      else if ($CommandStatus === 3) {
        print($Lol.'Every part that is switched on is ready, by what could be learned without handing a scanner a file.'.$Lol);
        warningEntry('Coverage was asked for with --probe, & no scanner was handed a file. '.$notesText); }
      else {
        print($Lol.'Every part that is switched on is ready.'.$Lol);
        logEntry('Coverage was asked for'.($probeWasAsked === TRUE ? ' with --probe' : '').', & every part that is switched on is ready.'); }
      if ($probeWasAsked !== TRUE) print($Lol.'  php '.$entryPoint.' --app-coverage --probe    Also hands each scanner a file to judge, & loads every other pipeline.'.$Lol);
      print($Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coverageWasGathered, $coverageIsWhole, $scannersWereAsked, $coverageRows, $coverageNotes, $coverageNote, $shortfallSentence, $notesText, $entryPoint, $partsPrinted, $typedValue, $probeWasAsked);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --app-coverage-scheduled, which looks at every part as --app-coverage does & says which has stopped watching since it last looked, from v0.0.8.
// / Accepts what was typed after the command, which must be nothing, & whether --probe was typed, which it must not have been, in that order.
// / Returns the exit status: 0 where coverage is whole, 1 where it is not, & 2 where the parts were not listed or the command was refused.
// / systemd runs this from the timer the Engine's Setup Core writes for it, & root runs it by hand to see what the timer will do.
// / It looks & hands no scanner a file, so it never holds the lock a scan needs, & a scan that begins while it runs is not refused.
// / What it sees is compared with what the last check wrote down, by coverageChanges(). Each part that stopped watching, or is watching that was not,
// / is a warning & an event, which noteCoverageChange() makes. A check with no earlier one to compare with says so, through noteCoverageBaseline().
// / Then what it saw is written down for the next check. The events are kept first, so a check that is ended between the two has its changes found again
// / by the next, & a change is in the event record once at least.
// / Coverage that is not whole is a warning each time, & leaves the unit of the timer failed, which is how an administrator is told without asking.
// / Nothing is waited on, & the status is the same whether or not an event or the record could be written.
function runScheduledCoverageCommand($typedValue, $probeWasAsked) {
  // / Set variables.
  global $EngineApplicationVersion, $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $coverageWasGathered = $coverageIsWhole = $recordWasRead = $recordWasSaved = FALSE;
  $coverageRows = $coverageNotes = $coverageRecord = $coverageChanges = $coverageChange = array();
  $coverageNote = $shortfallSentence = $notesText = $entryPoint = $recordNotice = $saveNotice = '';
  $partsPrinted = 0;
  $entryPoint = engineApplicationEntryPoint();
  if (trim((string)$typedValue) !== '' or $probeWasAsked === TRUE) {
    warningEntry('The command --app-coverage-scheduled was refused, because it takes no value & no flag, & one was typed.');
    print($Lol.'--app-coverage-scheduled takes no value & no flag. It looks at each part & hands no scanner a file.'.$Lol.$Lol.'  php '.$entryPoint.' --app-coverage-scheduled'.$Lol.'  php '.$entryPoint.' --app-coverage --probe     Also hands each scanner a file to judge.'.$Lol.$Lol); }
  else {
    list ($coverageWasGathered, $coverageIsWhole, $coverageRows, $coverageNotes) = gatherCoverage(FALSE);
    $notesText = printableText(implode(' ', array_map('strval', (array)$coverageNotes)), TRUE);
    if ($coverageWasGathered !== TRUE) {
      warningEntry('The check of coverage on a schedule could not say what is watching. '.$notesText);
      print($Lol.'What is watching could not be said. '.$notesText.$Lol.$Lol.'  php '.$entryPoint.' -v    Says what is installed & what was refused.'.$Lol.$Lol); }
    else {
      $CommandStatus = ($coverageIsWhole === TRUE) ? 0 : 1;
      $shortfallSentence = coverageShortfall($coverageRows);
      list ($recordWasRead, $coverageRecord, $recordNotice) = readCoverageRecord();
      print($Lol.'What is watching, as HRProtect '.printableText((string)$EngineApplicationVersion, TRUE).' stands on this server.'.$Lol);
      $partsPrinted = printCoverageParts($coverageRows);
      print($Lol);
      foreach ((array)$coverageNotes as $coverageNote) print('  '.printableText((string)$coverageNote, TRUE).$Lol);
      if ($recordWasRead !== TRUE) print('  '.noteCoverageBaseline($coverageRows, $coverageIsWhole, $recordNotice).$Lol);
      else {
        $coverageChanges = coverageChanges($coverageRecord['Parts'], $coverageRows);
        foreach ($coverageChanges as $coverageChange) print('  '.noteCoverageChange($coverageChange, $coverageRecord['CheckedAt']).$Lol);
        if (count($coverageChanges) === 0) print('  No part has stopped watching, & none has begun to, since the last check, on '.date('F j, Y, g:i a', $coverageRecord['CheckedAt']).'.'.$Lol); }
      list ($recordWasSaved, $saveNotice) = saveCoverageRecord($coverageRows, $coverageIsWhole);
      if (!$recordWasSaved) warningEntry('What the check of coverage on a schedule saw could not be written down, so the next check says again what this one said had changed. '.$saveNotice);
      if ($CommandStatus === 1) {
        print($Lol.rtrim('Coverage is not whole. '.$shortfallSentence).$Lol.$Lol);
        warningEntry(rtrim('The check of coverage on a schedule found coverage not whole. '.trim($shortfallSentence.' '.$notesText))); }
      else {
        print($Lol.'Every part that is switched on is ready.'.$Lol.$Lol);
        logEntry('The check of coverage on a schedule found every part that is switched on ready.'); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coverageWasGathered, $coverageIsWhole, $recordWasRead, $recordWasSaved, $coverageRows, $coverageNotes, $coverageRecord, $coverageChanges, $coverageChange, $coverageNote, $shortfallSentence, $notesText, $entryPoint, $recordNotice, $saveNotice, $partsPrinted, $typedValue, $probeWasAsked);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to handle every command line argument beginning --app, which the kernel hands to this application.
// / Accepts the command, its target & its second target, in that order. Returns the exit status the command earned, which the kernel exits with.
// / The kernel hands the command over in lower case & both targets as they were typed. Each is sanitized here, before anything reads it.
// / The command is a name, so sanitize() cleans it, which also takes the dashes from its front. A command that sanitize() changed any other way is not a command.
// / A target may be a path, so sanitizePath() accepts it whole or refuses it whole, & a command is not run with a target that was refused.
// / Each command then sanitizes its own target for what it is, so none depends on having been called from here.
// / Every command here is root's alone. A scan reads files no other account may read, & the quarantine is a folder no other account may open.
// / Every one needs the Engine, which holds the pipelines & the sandbox, so none runs without it.
// / -y, --detach & --probe are flags & never targets, so each is taken out of both targets. A flag is typed last.
// / The kernel hands over the two values that follow the command, so a value typed after a flag is in neither & would be lost. A command is not run with one.
// / Each argument is sanitized before it is compared, & is a flag only where sanitize() changed nothing but the dashes it begins with.
// / --app-scan-worker is what a scan in the background runs as. It is answered here & is not listed, because nobody types it.
// / --app-scan-scheduled is what the timer of the scan on a schedule runs, from v0.0.7. It is listed, because root types it to see what the timer will do.
// / --app-coverage-scheduled is what the timer of the check of coverage runs, from v0.0.8, & is listed for the same reason.
function applicationArgumentHandler($applicationCommand, $commandTarget, $commandSecondTarget) {
  // / Set variables.
  global $RunningAsRoot, $EngineActive, $Lol, $EnableMemoryProtection;
  $CommandStatus = 2;
  $knownCommands = array('app-scan', 'app-scan-status', 'app-scan-stop', 'app-scan-scheduled', 'app-quarantine', 'app-restore', 'app-purge', 'app-events', 'app-event', 'app-coverage', 'app-coverage-scheduled');
  $commandFlags = array('-y', '--yes', '--detach', '--probe');
  $cliArgument = $typedArgument = $flagName = '';
  $detachWasAsked = $probeWasAsked = $flagIsSanitized = $argumentIsFlag = $flagWasTyped = $valueFollowsFlag = FALSE;
  $cliArguments = $userRecord = array();
  $cliArgumentCount = 0;
  $cliCommand = $cliTarget = $cliSecondTarget = $userName = $commandName = '';
  $cliConfirmed = $cliVectorParsed = $commandIsSanitized = $commandWasTyped = $targetIsSanitized = $secondIsSanitized = FALSE;
  list ($commandName, $commandIsSanitized) = sanitize((string)$applicationCommand, TRUE);
  $commandWasTyped = ($commandIsSanitized && '--'.$commandName === (string)$applicationCommand);
  list ($commandTarget, $targetIsSanitized) = sanitizePath($commandTarget, FALSE);
  list ($commandSecondTarget, $secondIsSanitized) = sanitizePath($commandSecondTarget, FALSE);
  list ($cliArguments, $cliArgumentCount, $cliCommand, $cliTarget, $cliSecondTarget, $cliConfirmed, $cliVectorParsed) = parseArgumentVector(isset($_SERVER['argv']) ? $_SERVER['argv'] : array());
  if (in_array(strtolower(trim($commandTarget)), $commandFlags, TRUE)) $commandTarget = '';
  if (in_array(strtolower(trim($commandSecondTarget)), $commandFlags, TRUE)) $commandSecondTarget = '';
  foreach (array_slice((array)$cliArguments, 1) as $cliArgument) {
    $typedArgument = is_string($cliArgument) ? strtolower(trim($cliArgument)) : '';
    list ($flagName, $flagIsSanitized) = sanitize($typedArgument, TRUE);
    $argumentIsFlag = ($flagIsSanitized && in_array($typedArgument, $commandFlags, TRUE) && ltrim($typedArgument, '-') === (string)$flagName);
    if ($argumentIsFlag && $typedArgument === '--detach') $detachWasAsked = TRUE;
    if ($argumentIsFlag && $typedArgument === '--probe') $probeWasAsked = TRUE;
    if ($argumentIsFlag) $flagWasTyped = TRUE;
    else if ($flagWasTyped) $valueFollowsFlag = TRUE; }
  if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) $userRecord = @posix_getpwuid(posix_geteuid());
  $userName = (is_array($userRecord) && isset($userRecord['name'])) ? (string)$userRecord['name'] : 'an account that is not root';
  if (!$commandWasTyped) {
    warningEntry('A command beginning --app was refused, because it holds something a command may not.');
    print($Lol.'What was typed is not a command. HRProtect has --'.implode(', --', $knownCommands).'.'.$Lol.'Run -h to see what each does.'.$Lol.$Lol); }
  else if (!in_array($commandName, $knownCommands, TRUE) && $commandName !== 'app-scan-worker') {
    warningEntry('The command --'.$commandName.' was supplied, & HRProtect has no such command.');
    print($Lol.'HRProtect has no --'.$commandName.' command. It has --'.implode(', --', $knownCommands).'.'.$Lol.'Run -h to see what each does.'.$Lol.$Lol); }
  else if (!$EngineActive or !function_exists('refuseCommandForUser')) {
    $CommandStatus = 1;
    warningEntry('The command --'.$commandName.' was refused, because the Engine is not loaded.');
    print($Lol.'The --'.$commandName.' command needs the Engine, which is not loaded. Run -v to see why.'.$Lol.$Lol); }
  else if (!$RunningAsRoot) $CommandStatus = refuseCommandForUser('--'.$commandName, $userName, 'The command --'.$commandName.' was refused to '.$userName.', because only root may run it.');
  else if (!$targetIsSanitized or !$secondIsSanitized) {
    warningEntry('The command --'.$commandName.' was refused, because what followed it is not something a path or a name may hold.');
    print($Lol.'What followed --'.$commandName.' was refused. A path or a name holds no control character, names no stream such as phar://, & is no longer than PHP opens.'.$Lol.$Lol); }
  else if ($valueFollowsFlag) {
    warningEntry('The command --'.$commandName.' was refused, because something was typed after a flag & would not have been read.');
    print($Lol.'What followed --'.$commandName.' was refused. -y, --detach & --probe are typed last, & what was typed after one would not have been read.'.$Lol.$Lol); }
  else if ($commandName === 'app-scan' && $detachWasAsked) $CommandStatus = startDetachedScan($commandTarget, $commandSecondTarget);
  else if ($commandName === 'app-scan') $CommandStatus = runScanCommand($commandTarget, $commandSecondTarget);
  else if ($commandName === 'app-scan-worker') $CommandStatus = runScanWorker($commandTarget);
  else if ($commandName === 'app-scan-status') $CommandStatus = runScanStatusCommand();
  else if ($commandName === 'app-scan-stop') $CommandStatus = runScanStopCommand($commandTarget);
  else if ($commandName === 'app-scan-scheduled') $CommandStatus = runScheduledScanCommand($commandTarget);
  else if ($commandName === 'app-quarantine') $CommandStatus = runQuarantineCommand($commandTarget);
  else if ($commandName === 'app-restore') $CommandStatus = runRestoreCommand($commandTarget, $commandSecondTarget);
  else if ($commandName === 'app-events') $CommandStatus = runEventsCommand($commandTarget, $commandSecondTarget);
  else if ($commandName === 'app-event') $CommandStatus = runEventCommand($commandTarget);
  else if ($commandName === 'app-coverage') $CommandStatus = runCoverageCommand($commandTarget, $probeWasAsked);
  else if ($commandName === 'app-coverage-scheduled') $CommandStatus = runScheduledCoverageCommand($commandTarget, $probeWasAsked);
  else $CommandStatus = runPurgeCommand($commandTarget, $cliConfirmed);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $knownCommands, $commandFlags, $cliArgument, $typedArgument, $flagName, $detachWasAsked, $probeWasAsked, $flagIsSanitized, $argumentIsFlag, $flagWasTyped, $valueFollowsFlag, $cliArguments, $userRecord, $cliArgumentCount, $cliCommand, $cliTarget, $cliSecondTarget, $userName, $commandName, $cliConfirmed, $cliVectorParsed, $commandIsSanitized, $commandWasTyped, $targetIsSanitized, $secondIsSanitized, $applicationCommand, $commandTarget, $commandSecondTarget);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The main logic of the program that makes use of the functions above.

// / The kernel is checked, then loaded, before anything else runs.
// / Everything below calls into it, quickDie included, so this is the one place in the
// / application allowed to halt without quickDie, because a missing kernel takes quickDie with
// / it. Each halt prints its message & exits with status one.
// / It is found beside this file rather than through $InstLoc, which comes from a
// / configuration that has not been read yet & may name a different installation entirely.
// / The version is read with the same pattern readComponentVersion uses, because that
// / function lives in the kernel & so cannot be asked before it is loaded. A mismatched
// / kernel is never executed, the same guarantee a mismatched Engine gets.
// / The build cannot write this pin or the Engine's, because it runs inside both. Move them
// / by hand, with the version each file declares.
// / The name this application goes by until config.php names it. The kernel labels whatever it reports with it before config.php is read.
$DefaultApplicationName = 'HRProtect';
$RequiredKernelVersion = 'v4.2.5';
$KernelFile = dirname(__FILE__).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'Kernel'.DIRECTORY_SEPARATOR.'kernel.php';
$KernelVersionMatch = array();
if (!is_readable($KernelFile)) {
  print('ERROR!!! '.$DefaultApplicationName.'-28006, The kernel is missing or unreadable at '.$KernelFile.'! Nothing can be loaded or logged without it.'.PHP_EOL);
  exit(1); }
if (!preg_match('/\$KernelVersion\s*=\s*\'([^\']+)\'/', (string)@file_get_contents($KernelFile), $KernelVersionMatch) or ltrim($KernelVersionMatch[1], 'vV') !== ltrim($RequiredKernelVersion, 'vV')) {
  print('ERROR!!! '.$DefaultApplicationName.'-28007, The kernel at '.$KernelFile.' reports '.(isset($KernelVersionMatch[1]) ? $KernelVersionMatch[1] : 'no version').' & this application requires '.$RequiredKernelVersion.'!'.PHP_EOL);
  exit(1); }
$KernelVersionMatch = array();
require_once ($KernelFile);

// / Root runs nothing an account other than root could have changed. The tree this file is in
// / is read as soon as the kernel that reads it is loaded, & before anything else in it runs.
// / The check is consumed & not acted on further here. verifyCodeIsTrustedByRoot halts every
// / command but a repair itself, says so, & a repair reads the tree again as it finishes, so
// / FALSE reaching this line means a repair that has already been warned about is running.
// / This file names itself, so a refusal names the command that gives the tree back to root.
$CodeIsTrusted = verifyCodeIsTrustedByRoot(dirname(__FILE__), basename(__FILE__));

// / The following code resets PHP's time limit for execution.
$TimeReset = setTimeLimit();
if (!$TimeReset) quickDie('Could not set the execution timer!', 3);

// / The following code sets date & time related variables.
list ($TimeIsSet, $Date, $Time, $EpochTime) = verifyTime();
if (!$TimeIsSet or !$Date or !$Time) quickDie('Could not verify timezone!', 4);

// / The following code verifies that the installation is valid.
list ($InstallationIsVerified, $ConfigFile, $Version, $CoreLoaded) = verifyInstallation();
if (!$InstallationIsVerified) quickDie('Could not verify installation!', 5);

// / The following code verifies that string inputs to the core are properly sanitized.
list ($InputsAreVerified, $Token1, $Token2) = verifyInputs();
if (!$InputsAreVerified) quickDie('Could not verify inputs!', 6);

// / The following code verifies enough user information to generate a unique session identifier.
list ($SessionIsVerified, $IP, $HashedUserAgent) = verifySession();
if (!$SessionIsVerified) quickDie('Could not verify session!', 7);

// / The following code verifies the tokens supplied by the user, if any.
// / If no tokens were supplied by the user, generate new ones.
list ($TokensAreValid, $Token1, $Token2) = verifyTokens($Token1, $Token2);

// / The following code generates a series of unique session identifiers.
list ($SesHashIsVerified, $SesHash, $SesHash2, $SesHash3, $SesHash4) = verifySesHash($Token1);
if (!$SesHashIsVerified) quickDie('Could not verify unique session identifier!', 8);

// / The following code reads the Engine configuration, which is data rather than code.
// / It is read here, before the logging environment, & the Engine itself is verified &
// / loaded later. verifyLogs() decides the name of the logfile & some of that decision belongs to
// / the Engine, so the settings have to exist before it runs.
// / An absent configuration is not an error. Every setting it carries has a local fallback
// / & the Engine reports its own absence when it is verified.
$EngineConfigPath = $InstLoc.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'Engine'.DIRECTORY_SEPARATOR.'engineConfig.php';
if (file_exists($EngineConfigPath)) require_once ($EngineConfigPath);

// / The following code names the worker this process is, where it is a scan in the background.
// / The kernel gives a worker a logfile of its own, named from this, as it verifies the logging environment.
// / It is empty for every other command, which then logs where it always did.
$LogWorkerIdentifier = scanWorkerIdentifier();

// / The following code verifies the logging environment.
list ($LogFileExists, $LogFile) = verifyLogs();
if (!$LogFileExists) quickDie('Could not verify logging environment!', 9);
if ($Verbose) logEntry('Verified logging environment.');

// / The following code verifies & loads the Engine, which provides the environment this application runs in rather than anything it does.
// / The kernel's loadEngine() verifies it, loads it & has it start, & the Engine's startEngine() builds everything a request hangs off it.
// / It is loaded before this application's own globals, & that position is not negotiable, because the session's folders are the Engine's.
// / An Engine that is missing or mismatched is a warning, & what is lost is named while everything that does not depend on it carries on.
list ($EngineActive, $EngineVersion) = loadEngine();

// / The following code sets this application's own global variables for the session.
list ($GlobalsAreVerified) = verifyGlobals();
if (!$GlobalsAreVerified) errorEntry('Could not verify globals!', 11, TRUE);
else if ($Verbose) logEntry('Verified globals.');

// / The following code decides if the security context being attempted matches a valid CLI or web request.
// / The kernel's runCommandLine() reads the command line, answers -v & -h, hands an argument beginning --app to this application's
// / handler & every other command to the Engine. It names this file in what it prints. Error 27 should not be possible.
list ($CommandLineHandled, $UserType, $CommandLineStatus) = runCommandLine(basename(__FILE__));

// / This release has no web interface, so a web request is refused in one sentence & served nothing.
// / The refusal is a warning rather than an error, because a request this application handled correctly is not a fault.
// / Nothing is admitted, so no session folder is made & nothing is swept for a request that is served nothing.
// / The sentence is plain text & is sent as plain text, with the status a refusal has. This core holds no page & builds none.
if (!$CommandLineHandled && $UserType === 'web') {
  warningEntry('A web request was refused, because this release has no web interface.');
  if (!headers_sent()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8'); }
  print('This server offers no web interface. Run  php '.basename(__FILE__).' -h  on the server.'.PHP_EOL); }

// / Stop execution of the application, with the status a command line earned.
// / A web request never sees a status, so it exits 0.
// / A handled command line exits with the status its command set.
exit($CommandLineHandled ? (int)$CommandLineStatus : 0);
// / -----------------------------------------------------------------------------------
