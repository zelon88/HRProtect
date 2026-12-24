<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProtect, Copyright on 11/16/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v1.0.1.
// / This application's Engine settings, loaded after engineConfig.php, so anything it sets wins.
// / engineConfig.php belongs to the Engine & is replaced wholesale when a newer Engine arrives, while this file belongs to the application & survives that.
// / So an Engine upgrade is a directory copy.
// / Set only what differs, because a setting repeated here at the Engine's value silently stops tracking the Engine's default when that default changes.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRProtect-35000, An engine configuration cannot be loaded directly!');
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / What this application is called.
// / The Engine uses the name in log entries & error numbers, & the slug wherever a name has
// / to survive a filesystem or a socket path.
$EngineApplicationName = 'HRProtect';

// / HRProtect is started through protectCore.php.
$EngineEntryPoint = 'protectCore.php';
$EngineApplicationSlug = 'hrprotect';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / Which way work moves through this application.
// / HRProtect runs as root from a terminal or a schedule & hands each file to a scanner inside a sandbox.
// / Nothing untrusted asks anything privileged for permission, so no listening socket is opened at all.
// / A socket that does not exist cannot be authenticated to, forged against or replayed.
$EngineDispatchDirection = 'work-downward';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The providers. Every one names a function this application defines, & the Engine calls what it is given without knowing anything else about it.
// / This is the whole of how the Engine learns about an application, through these names.
// / The Engine asks the operator on the terminal & repairs the installation itself, so this application names no prompt & no repair of its own.
// / It keeps no policy on the host beside the Engine's own sandbox profile, so it names no policy check either.
// / It offers no workflows & no accounts, so it names no operation provider & leaves the Engine's accounts off.
// /
// / An Engine with none of them still runs & does less, which is the correct degradation
// / rather than a failure. See ABOUT_ENGINE_CONTRACT.txt.

// /   Returns the configuration model for this application's own half of config.php. What a config file cannot say about itself.
$EngineConfigModelProvider = 'applicationConfigModel';

// /   Returns what only this application knows for the report -v prints, its scanners, its policy & its quarantine.
$EngineReportProvider = 'applicationVersionReport';

// /   Returns what only this application knows for the help -h prints, its description, its arguments, its sections & its address.
$EngineHelpProvider = 'applicationHelpInfo';

// /   Returns the sandbox profiles this application's scanners run under. The Engine asks for them as it starts, assembles
// /   a sandbox from each & knows nothing about any scanner named in them.
$EngineSandboxProvider = 'getSandboxProfiles';

// /   Moves a manager that has run for a while on to the logfile it should be writing now.
$EngineLogProvider = 'refreshLogFile';

// /   Returns the commands of this application's own that systemd runs on a schedule: the scan, & from v0.0.8 the check of coverage.
// /   The Engine writes a service & a timer for each, enables neither & knows nothing about what either does.
$EngineTimerProvider = 'applicationTimers';

// /   Handles every argument beginning --app. A scan & the quarantine are reached this way.
// /   The handler returns the exit status its command earned, which the kernel hands on as the status of the process.
$EngineApplicationArgumentHandler = 'applicationArgumentHandler';

// /   A worker of this application's writes a log of its own, named for the work it does.
// /   A scan in the background is the only worker, & it may run for an hour, so what it did is read in one file that holds nothing else.
// /   protectCore.php names the worker before the logging environment is verified. Every other command logs where it always did.
$EnginePerWorkerLogFiles = TRUE;

// /   The defaults this application gives the Engine's settings, where the Engine's own would not do.
// /   A setting's name, documentation & default are the Engine's, in Resources/Engine/config-template.php, & a default here
// /   replaces only the value, in a config.php written from the templates & in what a reset writes.
// /   Each value is written as config.php writes it, so a string carries its quotes.
// /   HRProtect names itself & its folders, & says where its updates come from.
// /   Its commands are run at a terminal, where the kernel repeats each warning & error it logs & a scan prints what it found.
// /   The entries that only narrate are off, so a log holds what happened & not each step taken.
// /   It has no workflows, so the three settings that offer them are off.
// /   It hands work downward & asks no listener for a budget, so resource awareness is off.
// /   Scan is the one kind of work it runs, so that is the one ceiling it names.
// /   That ceiling is switched off as shipped. A scan is a command root runs, & a ceiling on a command root runs has yet to be proven on a host with systemd.
// /   An administrator who wants it sets --Enable Per Conversion Limits-- to TRUE.
// /   The Engine stops any command that runs longer than --Maximum Per Conversion Runtime-- allows, from v0.0.9, whatever that setting says.
// /   Scan is the one kind of work here too, so it is the one time limit named, at the Engine's own figure of an hour for one scanner command.
// /   A scanner the limit stops gave no verdict, so what it was reading is reported as not scanned & is never called clean.
$EngineSettingDefaults = array(
  'InstLoc' => "'/var/www/html/HRProprietary/HRProtect'",
  'ConvertLoc' => "'/DATA/HRProtect'",
  'ApplicationName' => "'HRProtect'",
  'ApplicationTitle' => "'HRProtect'",
  'UpdateSourceRepository' => "'zelon88/HRProtect'",
  'Verbose' => 'FALSE',
  'EnableWorkflows' => 'FALSE',
  'EnableWorkflowBuilder' => 'FALSE',
  'EnableWorkflowImportExport' => 'FALSE',
  'EnableResourceAwareness' => 'FALSE',
  'EnablePerConversionLimits' => 'FALSE',
  'MaximumPerConversionResources' => "array('Scan' => '50,2048')",
  'MaximumPerConversionRuntime' => "array('Scan' => 3600)");
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The pipelines this application accepts & the exact version each must report.
// / This is an allowlist. A folder under Resources/Pipelines that is not named here is never
// / read, never required & never enumerated, however it got there.
// / Accepting a pipeline, or moving one to a new version, is one line here, & no Engine version moves for it.
// / The order is the order pipelines are enumerated & listed in.
// / Each is the Engine's library's from v0.0.9, adopted whole, at the version its own folder declares. The three were this application's
// / own until then, & the library took each as it was. A pipeline that is the library's carries no lineage mark, because a pipeline is not the Engine.
// / So the version a pipeline declares, & its pin here, never carry one, & the Pipeline Core refuses a pin that does.
// / A file of a pipeline that this application changed carries ur on its own stamp, in its header, until the library has taken the change.
// / Quarantine's pipeline.php & ScanCore's do, from v1.0.1. Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt has each change.
// / The ScanCore pipeline carries the ScanCore program in its own folder, at Resources/Pipelines/ScanCore/ScanCore.
$EngineAcceptedPipelines = array(
  // / Scanner pipelines. They declare no formats & are chosen by name.
  'ScanCore' => 'v5.0.1',
  'ClamAV' => 'v4.3.1',
  // / A pipeline of kind file. It moves a file into the quarantine, lists what is there, puts a file back & removes one.
  'Quarantine' => 'v4.3.1');

// / Where each of this application's own pins reads its version from.
// / php protectCore.php --build --pins --write writes every pin from the files named here,
// / so none of this application's pins is moved by hand. The kernel's & the Engine's are,
// / because the build runs inside both & cannot rewrite what loads it.
// / Paths are relative to the installation. The Engine knows where its own
// / components live, so they are not listed.
// / $RequiredSecretVersion has no entry, because no shipped file declares it. It is the
// / format of a file this application writes, & it is moved by hand when that format changes.
// / The Event Core has none from v0.0.9, because it is one of the Engine's components, whose place the Engine knows.
$EnginePinSources = array(
  'ConfigVersion' => 'Resources/Contract/config-template.php',
  'DependsVersion' => 'Resources/Contract/depends.php');

// / Every location this application keeps on disk, by the setting that holds it, & its role.
// / The role says what a location is. The Engine decides what that means for its owner & its
// / mode, & this contract cannot ask for a mode, so a location can never be made writable by
// / the account root is protecting itself from. -fp & the Environment Manager apply them.
// /   code       The installation. root's, 0755 & 0644, read by the web server account.
// /   data-root  The data location itself. root's & 0755, & never walked.
// /   secret     The folder secrets are kept in. root's, the web server account's group &
// /              0750, & never walked.
// /   web        A folder the web server account writes. 0700 & never walked by root.
// /   root-only  root alone. 0700 & 0600.
// /   shared     A folder other software shares. Checked & never walked.
// / See Documentation/ABOUT_MANAGED_LOCATIONS.txt.
// / The data location is owned by root, & a folder for each kind of file hangs off it with its own role.
// / The Engine's own folders are named as every application names them. EventLoc is one of them from v0.0.9.
// / It is Events, where the Event Core keeps the record of what was done & found, & the kernel says where it is.
// / QuarantineLoc is Quarantine, where a file a scan was told to quarantine is kept with the record that says where it came from.
// / ReportLoc is Reports, where each scan writes what it found.
// / ScanWorkLoc is Scans, where a scanner writes what it unpacks & its own log while it runs, & nothing is kept once a scan ends.
// / All four are root's alone, because each holds files, or the names of files, from anywhere on this server.
// / This release serves nothing to a browser, so no location has the served role.
$EngineManagedLocations = array(
  'ProprietaryLoc' => 'shared',
  'InstLoc' => 'code',
  'DataRootLoc' => 'data-root',
  'SecretLoc' => 'secret',
  'SessionLoc' => 'web',
  'CacheLoc' => 'web',
  'LogDir' => 'web',
  'ManagerSocketDir' => 'web',
  'EngineDir' => 'root-only',
  'BackupLoc' => 'root-only',
  'QuarantineLoc' => 'root-only',
  'ReportLoc' => 'root-only',
  'ScanWorkLoc' => 'root-only',
  'EventLoc' => 'root-only');

// / The entries at the top of a release that make up the application, & nothing else.
// / -fp run from a tree that is not installed copies exactly these into the application folder
// / in the data location, & the hosted location loses only what is a copy of one of them.
// / Whatever else shares the folder a release was unpacked into is never taken along & never removed.
// / See Documentation/ABOUT_MANAGED_LOCATIONS.txt.
$EngineApplicationLayout = array('protectCore.php', 'index.html', 'README.md', 'LICENSE', 'Documentation', 'Resources');

// / Paths inside an installation that no release of this application ships, by their path below it, from v0.0.9.
// / -fp takes each one away as root, without following anything in it, once it has given the rest of the installation to root.
// / So a release unpacked over an earlier one installs, & the installation holds no code this release does not ship.
// / Each must stay inside the installation, & one that names . or .. is refused.
// / Resources/Cores/eventCore.php was the Event Core until v0.0.9, when the Engine's own, in Resources/Engine/Cores, replaced it.
// / The file is named & its folder is not, because Resources/Cores is where a core of this application's own goes, & a later release may ship one.
// / Resources/ScanCore is where ScanCore was until v0.0.9, when it moved into the ScanCore pipeline's folder.
// / Nothing a release ships may be named here, because -fp would take it out of every installation.
// / See Documentation/ABOUT_MANAGED_LOCATIONS.txt.
$EngineRetiredPaths = array('Resources/Cores/eventCore.php', 'Resources/ScanCore');

// / The settings in config.php that each shared name reads, & the values this application works
// / out from them as it starts. Operators keep the names they have always used, & the shared
// / layers ask for a value by a name that says nothing about this application.
// / HostedLocation is the folder the loader is kept in, ServerURL is the address of that folder,
// / & DocumentRoot is the web server's document root.
// / DefaultScanner is the scanner a scan runs when none is named.
// / LiftNamespaceRestriction says whether -fp may lift the kernel's AppArmor restriction on unprivileged namespaces where this application's own profile cannot carry a sandbox.
// / MaintainProtectionFile says whether the Engine keeps a protection file in a folder a web server could reach.
// / ScannerScratchFolder is the folder a scanner pipeline writes what it unpacks & its own log into while it runs.
// / ScanCoreMemoryLimit, ScanCoreChunkSize, ScanCoreVerbose & ScanCoreDebug are what the ScanCore pipeline runs ScanCore with.
// / A scanner pipeline asks for each by these names, so it names no setting of any one application.
// / No workflow setting & no account setting is mapped, so this application has no workflows & no accounts, whatever config.php holds.
$EngineSettingNames = array(
  'DefaultScanner' => 'DefaultVirusScanner',
  'HostedLocation' => 'HostedLoc',
  'ServerURL' => 'FullURL',
  'DocumentRoot' => 'ServerRootDir',
  'MaintainProtectionFile' => 'MaintainHTAccess',
  'LiftNamespaceRestriction' => 'AllowUnprivilegedNamespaces',
  'ScannerScratchFolder' => 'ScanScratchDir',
  'ScanCoreMemoryLimit' => 'ScanCoreMemoryLimit',
  'ScanCoreChunkSize' => 'ScanCoreChunkSize',
  'ScanCoreVerbose' => 'ScanCoreVerbose',
  'ScanCoreDebug' => 'ScanCoreDebug');
// / -----------------------------------------------------------------------------------
?>
