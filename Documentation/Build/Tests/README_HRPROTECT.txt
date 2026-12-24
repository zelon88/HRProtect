HRProtect's own tests & tools, & the scripts that bring HRProtect to a release of the HRProprietary Engine.

None of this is part of what an installation runs. Nothing here is loaded by protectCore.php.

Through v0.0.9 these were kept in an archive outside the tree, in two folders, tests & adoption. From v1.0.0 they are in the tree,
in this folder & in Documentation/Build/Adoption, so that a tool is kept where the code it measures is kept, at the same commit.
THE TOOLS declares each as it stands at v1.0.1, & WHAT A HOST MUST HAVE says what a machine must have & allow before any of them
is run on it. WHAT HAS BEEN RUN AT v1.0.1 follows, with what v1.0.1 changed in the tests & what its runs found. THE RECORD OF
v1.0.0 is what this file said of that release, as it was written then, & everything from THE RECORD THROUGH v0.0.9 on is as it
was written then as well, but that each file is named as it was named when it came into the tree. Where the record names a file
by tests/ & this folder does not hold it, WHAT LEFT THIS FOLDER says where it went. The record's hrprotect-upgrade-to-v009.sh is
not in the tree either, & WHAT v1.0.0 CHANGES IN THE TESTS says what stands for it.


THE TOOLS.

Each is HRProtect's own, & is declared here as Purple_Team's SOP-007 asks of a tool that gives evidence for a release: what it
measures, how it is run, what it needs, how many checks it holds, what it has been seen to fail on & what it cannot see.
The Engine declares its own tests & tools, in Documentation/Build/Tests/README.txt & Documentation/ABOUT_QUALITY_CONTROL.txt.

Every command is typed in the root of the tree. TREE is that root, named from the filesystem root, with no link in it.
ENGINE is the HRProprietary repository, or a starter kit of it, unpacked. It is read & never changed.
EARLIER is the tree of the release before, which is v1.0.0, used for nothing else. It is read & never changed.
Each needs root, bubblewrap & PHP 8.1 or later with posix, & none needs a network. What one needs beyond that is said beside it,
& what the machine itself must have & allow is in WHAT A HOST MUST HAVE.
Python is told to write no bytecode, so that nothing is left in the tree.

A tree taken out of git is written out by  git -c tar.umask=022 archive . Git keeps one bit of a file's mode, so a tree written
under a umask of 002 is one its group can write. Root refuses to run such a tree, with the Engine's error 28008, & check_adoption.py
reports the mode of each file of it. A checkout made under a umask of 022 has the same modes, & a .git beside the tree, which the
planter leaves out of its copy. Every run recorded here was made from an archive. The message checker gives up root, so the tree
it is run from must be one every account can read. A tree beneath a folder only root can enter stops it with status 2.

THE SIX UNIT SUITES. Each lifts functions out of protectCore.php as the tree has them, & runs only inside contained.sh.

  sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_hrprotect_check-cli.php TREE

  test_hrprotect_check-cli.php      Measures   The check of coverage on a schedule: where it stands, what it writes down & believes of
                                               what was written, which parts it says stopped watching, & what the command prints.
                                    Checks     285.
  test_hrprotect_coverage-cli.php   Measures   Which parts are watching: each row, what whole means, --probe, & a part the Engine does not offer.
                                    Checks     270.
  test_hrprotect_schedule-cli.php   Measures   HRProtect's two timers, the paths a run on a schedule reads, what a run writes down & its row.
                                    Checks     148.
  test_hrprotect_scan-cli.php       Measures   The scan in the foreground: what is typed, which scanners run, the walk, staging, the judge, the
                                               breaker, what is done with a finding, the report & the handler of commands.
                                    Needs      An account named www-data. It mounts a tmpfs beneath the scratch folder three times.
                                    Checks     316.
  test_hrprotect_events-cli.php     Measures   What protectCore.php does with the Engine's Event Core: the pin, the contract & the setting, each
                                               event a scan, the quarantine & a check keeps, the two commands that read the record, & -v.
                                    Checks     304.
  test_hrprotect_detach-cli.php     Measures   A scan in the background, its state, its stopping & its signals, a scan on a schedule with the
                                               real scan folder & lock, & a check of coverage on a schedule with every function of coverage real.
                                    Needs      An account named www-data. It sends itself TERM, INT & HUP, & starts sleep three times.
                                    Checks     242.

  Each prints one line for each check that failed & one line at the end, which holds the count. It exits 0 where every check passed,
  1 where one failed & 4 where it stopped itself, & one that stopped says why on its first line. A suite refuses a tree it could write to.
  Can fail    hrprotect-mutate.py is how each is seen to fail. Its numbers are beside it. F100-01 is a fault in config.php, which
              that tool does not change: test_hrprotect_events-cli.php fails 1 check of 304 on it, & passes the control C100-01.
  Cannot see  systemd, a web server or a network. The two scanner pipelines, which no unit suite lifts a function of. WHAT IS NOT CHECKED says more.

THE RUNNER OF THE SUITES, which is how the Engine is exercised ten times for a release, as Purple_Team's SOP-005 asks.

  hrprotect-suites.sh               Measures   Nothing by itself. It runs every suite that can be run from HRProtect's root, each by its own
                                               command: twenty five of the Engine's & HRProtect's six. Four of the Engine's install the
                                               application or build a sandbox as root, & are run inside contained-install.sh: test_folders,
                                               test_listener, test_pdf_pages & test_sandbox_root. Every other is run inside contained.sh.
                                    Run        sudo bash Documentation/Build/Tests/hrprotect-suites.sh RESULTS [ROUNDS]
                                    Needs      What each suite needs. RESULTS, a folder that does not exist yet, named from the filesystem root.
                                    Checks     None of its own. One round is 31 suite runs & 3958 checks, which it counts from each suite's last
                                               line. It writes one line for each run to RESULTS/summary.txt, & ends with ALL PASSED or NOT ALL PASSED.
                                    Can fail   F101-01, the fault of F100-01: it says  NOT ALL PASSED. 1 of 31 suite runs did not exit 0.  &
                                               exits 1. F101-10, the runner itself handing test_folders-cli.php to contained.sh, where that suite
                                               stops with 4 & judges nothing: it says  NOT ALL PASSED. 1 of 31 suite runs did not exit 0.  &
                                               exits 1, because a suite that stopped has not passed. With the control C100-02 it says ALL PASSED
                                               & exits 0.
                                    Cannot see The six suites it leaves out & names in its summary. test_starter-cli.php is run from the Engine's
                                               Starter. test_limits-cli.php, test_gate_programs-cli.php, test_outputs-cli.php,
                                               test_pipeline_output-cli.php & test_session_files-cli.php each test a pipeline or a module HRProtect
                                               does not carry, & stop from this root. Where the tree comes to hold one of those, the runner stops
                                               before it runs anything & says which suite is no longer one to leave out. A suite that was ended at
                                               forty minutes, or that stopped itself, leaves no count.

THE RUNNERS. Each runs only inside contained-install.sh, against an installation it makes itself in memory. From v1.0.1 each stops
with status 4 & the reason, before it makes a check, where that installation can build no sandbox. WHAT A HOST MUST HAVE says when.

  hrprotect-e2e.sh                  Measures   Every command, run against an installation made with -fp, as an administrator runs it. From
                                               v1.0.0, in its part 25, the sandbox a scan runs its scanner in, as root builds it. From v1.0.1,
                                               in its part 26, the log ScanCore wrote, as it is read back.
                                    Run        sudo bash Documentation/Build/Tests/contained-install.sh bash Documentation/Build/Tests/hrprotect-e2e.sh TREE [ENGINE]
                                    Needs      ENGINE for three of its checks, which put a file of the Engine's into the installation to see it refused.
                                               ClamAV for the scenarios that use it. unshare for two of its parts, & each says what it skipped.
                                    Checks     1030, in about two minutes.
                                    Can fail   F101-06, the pin of the Engine left at v5.1.5ur: 801 of 1030 fail, from -fp on. F101-07, the row
                                               ABOUT_COVERAGE.txt shows left at 1.0.0: 1 fails. F100-16, a config.php without a setting the
                                               Engine requires: 801 fail. F100-17, the sandbox root builds given no flag for /proc/sys:
                                               4 fail, the two scans of part 25 that must be clean, each by its status & by what it prints.
                                               F101-09, a file whose log could not be read back given no line of its own: 18 fail, in part 26.
                                               A section that plants a fault of its own says so.
                                    Cannot see A web server, which no test here starts, so its web tests are skipped. systemd. A network. Of a
                                               sandbox, more than part 25 tries: three settings beneath /proc/sys, with each scanner, as root.
                                               Of a log, more than part 26 tries: a link, a pipe & a file with a second name where the log was.
  hrprotect-stop-as-systemd.sh      Measures   A run on a schedule sent TERM as systemd sends it, at nine moments, with each scanner it finds.
                                    Run        sudo bash Documentation/Build/Tests/contained-install.sh bash Documentation/Build/Tests/hrprotect-stop-as-systemd.sh TREE
                                    Needs      ClamAV for the runs that use it. It is run three times for a release, because a signal lands
                                               where it lands, & each run says how many were over before it & in how many it ended ClamAV's
                                               version command.
                                    Checks     92, in about half a minute.
                                    Can fail   F100-13, the warning of a scan a signal stopped made an error of HRProtect's own: 1 fails, the
                                               check that nothing in the log is an error but the 502 it allows.
                                    Cannot see What systemd then says of the unit. systemd is not running where this runs.
  hrprotect-upgrade.sh              Measures   The upgrade to v1.0.1 from v1.0.0, by each way in, & the way back, which is by hand.
                                    Run        sudo bash Documentation/Build/Tests/contained-install.sh bash Documentation/Build/Tests/hrprotect-upgrade.sh EARLIER TREE
                                    Needs      EARLIER, the tree of v1.0.0, as its release held it or as the repository holds it, used for nothing else.
                                    Checks     158 expectations.
                                    Can fail   F101-03, protectCore.php requiring a config.php of v1.0.1 where the release adds no setting:
                                               6 of 158 fail. F101-04, README.md naming another folder in the first command that goes back:
                                               1 fails. F101-05, the config.php the release carries setting one value other than v1.0.0 did:
                                               1 fails.
                                    Cannot see An upgrade from any release but v1.0.0. A timer that is enabled through an upgrade, because systemd is
                                               not running where this runs. -u, because nothing here reaches a network.

THE MUTATION RUNNER, which proves that the unit suites fail when the code they test is wrong.

  hrprotect-mutate.py               Measures   Whether a unit suite fails on each small wrong change to protectCore.php.
                                    Run        sudo bash Documentation/Build/Tests/contained-install.sh python3 -I -B Documentation/Build/Tests/hrprotect-mutate.py TREE [--lines] [--guards] [--function NAME] [--list]
                                    Needs      Python 3. About thirty five minutes for --lines & eight for --guards, on two processors, with
                                               nothing else heavy beside it, because a suite that runs past two minutes is ended with its mutant.
                                    Checks     --lines, 1703 mutants made by rule: 1584 killed, 119 survived, & each of the 119 is explained.
                                               --guards, 172 mutants written by hand, every one killed.
                                    Cannot see The lines of protectCore.php that are in no function, the six functions no suite lifts, which it
                                               names, & every file of the Engine's.
  hrprotect-mutate-guards.json                 The 172 mutants written by hand: what each is, the text it is found by & the text put in its place.
  hrprotect-mutate-explained.txt               Each change that survives & alters nothing a suite could see, beneath the reason.

  None of the three changed at v1.0.1, so each keeps the stamp it had. protectCore.php changed in its stamp, its version, seven pins
  & one comment, none of them in a function, so the mutants are the ones v1.0.0 made.

THE FAULT PLANTER, which proves that every other tool here fails when the tree is wrong. It is new at v1.0.0.

  hrprotect-plant.py                Measures   Whether each tool fails on the faults declared for it. It plants one at a time in a copy of the
                                               tree, runs the tool by its own command, holds it to failing with the line the fault names, & writes
                                               the file back. Each tool must pass before its first fault & again after its last.
                                    Run        sudo python3 -I -B Documentation/Build/Tests/hrprotect-plant.py TREE ENGINE EARLIER SCRATCH [--faults=FILE] [--only=ID[,ID]] [--list]
                                    Needs      Python 3, & what each tool it runs needs. SCRATCH, a folder that does not exist yet, which every
                                               account can read, outside /tmp, /DATA, /var/www/html, /mnt, /run & /sys. Thirty to thirty five minutes.
                                    Checks     One verdict for each entry: CAUGHT, NOT CAUGHT or NOT PLANTED for a fault, & HELD or DID NOT HOLD
                                               for a control. It exits 0 only where every fault was caught, every control held, every tool
                                               passed before & after, & the copy is the tree again, byte for byte & mode for mode.
                                    Can fail   hrprotect-faults-check.json, its own proof: NOT CAUGHT for P100-01 & P100-02, DID NOT HOLD for
                                               P100-03, NOT PLANTED for P100-04 & CAUGHT for P100-05, then a line that begins  4 fault(s):
                                               1 caught & 3 not. 1 control(s): 0 held.  & it exits 1. A file of TREE changed while it ran
                                               once, at v1.0.0, & it said that the copy was not the tree again & exited 1.
                                    Cannot see A fault nobody declared. It shows that each tool can fail, & not that it fails wherever it should.
  hrprotect-faults.json                        The twenty faults & two controls of v1.0.1: for each, the tool that must catch it, the file, the text
                                               it is found by, the text put in its place & the line the tool must then print. A text its file does
                                               not hold exactly once is NOT PLANTED, so the list cannot fall behind the tree. A release adds its
                                               own entries & writes again the ones its stamp moved. Nine faults & the two controls are v1.0.0's,
                                               to the byte, & keep their names. Eleven are F101-01 to F101-11, & WHAT v1.0.1 CHANGES IN THE TESTS
                                               says which of v1.0.0's each stands for.
  hrprotect-faults-check.json                  The five entries that prove the planter, P100-01 to P100-05. Each says the verdict it must get.

THE ADOPTION SCRIPTS, in Documentation/Build/Adoption. They build the tree, & one of them holds it to the Engine.

  adopt.sh                          Does       Writes HRProtect's part into the Engine's documents & its error catalogue, then runs check_adoption.py.
                                    Run        bash Documentation/Build/Adoption/adopt.sh ENGINE TREE
  check_adoption.py                 Measures   Whether the tree's copy of the Engine is the Engine as it is distributed, by the eight rules its header lists.
                                    Run        python3 -I -B Documentation/Build/Adoption/check_adoption.py ENGINE TREE
                                    Needs      Python 3 & ENGINE. Neither root nor bubblewrap. It reads both trees & changes neither.
                                    Can fail   F101-02, a pin without its mark in engine.php, which is the Engine's but for its marks: MARKS.
                                               F100-07, a line of the Environment Core put back: MARKS & RECORD. F100-08, a line of the Engine's
                                               taken out of a document: DOCUMENTS. F100-09, an added file left out of the record's list: RECORD.
                                               Twenty more were planted by hand at v0.0.9, & each failed it.
                                    Cannot see Whether a changed function still does what it did.
  sync_engine.py                    Does       Writes the Engine's own files of a later release of the Engine over a copy of the tree, each with its mark.
                                    Run        python3 -I -B Documentation/Build/Adoption/sync_engine.py OLD_ENGINE NEW_ENGINE BASE_TREE OUT_TREE
                                    Needs      Python 3, the two releases of the Engine & the tree as it stands. OUT_TREE is a copy of BASE_TREE,
                                               which it writes in. It stops before it writes anything where OUT_TREE is not one.
                                    Can fail   It first writes the old Engine's files by the same rule & holds them to the base. A file where that fails is
                                               left alone & named. With the rule as it was first written, which marked every line of a stamp's
                                               shape, two files failed that proof & were named. As it is, it gave every file of the kernel's & the
                                               Engine's at v5.1.0, byte for byte, before it wrote v5.1.5's. At v1.0.1 it brought a copy of v1.0.0
                                               from the Engine's v5.1.5 to its v5.1.7: 69 same, 52 written, 19 added, 25 by hand & 0 gone. What
                                               it wrote beneath Resources/Kernel & Resources/Engine is what the tree holds, but for engine.php,
                                               which v1.0.0 had changed & which it left to be done by hand.
                                    Cannot see A file HRProtect changed, a document it adds to, a record or a pin of protectCore.php. It names each
                                               as left to do by hand.
  adopt_error_descriptions.py, engine_document_additions.txt, errors_block.txt, errors_guards.txt & errors_header_lines.txt
                                               What adopt.sh writes with. THE ADOPTION SCRIPTS, in the record, says what each holds.

THREE OF THE ENGINE'S TOOLS ARE HRPROTECT'S COPIES OR ADDITIONS, & wait in Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt as Changes 13, 14 & 15:
Documentation/Build/engine-doccheck.py, Documentation/Build/engine-messages-cli.php & test_messages-cli.php in this folder. The first two
were hrconvert2-doccheck.py & hrconvert2-messages-cli.php until the Engine's v5.1.7.
Documentation/Build/Tests/README.txt & Documentation/ABOUT_QUALITY_CONTROL.txt declare them. From v1.0.0 the planter holds each:
F100-03, the message checker counting a block that names no file as another tree's, fails 2 of the 43 checks of test_messages-cli.php.
F101-11, one of the twenty six names taken out of the doc checker's list, has the doc checker report NAMES & exit 1 from this root.
F100-05, a line of the catalogue that no longer says what protectCore.php logs, has the message checker report UNDOCUMENTED & STALE.

TWO FILES OF THE ENGINE'S PIPELINES ARE HRPROTECT'S COPIES, CHANGED, & wait in the same record as Changes 17 & 18, from v1.0.1.
Resources/Pipelines/Quarantine/pipeline.php carries v4.3.1ur, & the Engine's suite of that pipeline, test_quarantine-cli.php in this
folder, is changed with it & carries v4.3.2ur. It has 177 checks where it had 176. F101-08 has the pipeline open the name itself
where it makes a file, as it did until v1.0.1, & the suite fails 2 of the 177.
Resources/Pipelines/ScanCore/pipeline.php carries v5.0.0ur. Part 26 of hrprotect-e2e.sh holds the change, & F101-09 takes its verdict out.
Resources/Engine/engine.php is the Engine's own again, because the Engine has had Change 16 since its v5.1.6. Part 25 of
hrprotect-e2e.sh still holds what that change did, & F100-17 still takes it out.


WHAT A HOST MUST HAVE.

Nothing here said this until v1.0.1, because every machine these were written on had it. The Purple Team's inspection of v1.0.0 was
the first on a machine that did not, & its record NCR-0034 asks that it be said.

  PHP's mbstring & xml       Three of the Engine's suites that hrprotect-suites.sh runs need them. Without mbstring test_userkeys-cli.php
                             stops & test_kernel-cli.php fails one check, & without xml test_gate-cli.php fails twelve, as that inspection
                             saw. On Debian or Ubuntu they are the packages php-mbstring & php-xml. An installation asks for mbstring too.
  An account that may build a user namespace with bubblewrap, inside the runner
                             hrprotect-e2e.sh, hrprotect-stop-as-systemd.sh & hrprotect-upgrade.sh install HRProtect in memory, inside
                             contained-install.sh, & every scan there builds a sandbox. The planter runs those three, & the four
                             suites of the Engine's that hrprotect-suites.sh runs inside the same runner need it as well.
                             Ubuntu 24.04 as it is shipped refuses it: AppArmor denies an account no profile speaks for every
                             capability inside a user namespace it builds. On a machine itself the Engine answers that with a copy of
                             bubblewrap & a profile of its own, which -fp installs. The runner's root is read only, so neither can be
                             installed in it, & an installation made there can run no scan.
                             From v1.0.1 each of HRProtect's three looks at what the Engine said of the sandbox as its first -fp ended,
                             & where that is  Bubblewrap cannot build a namespace.  it prints one line that begins STOPPED. & says why,
                             & exits 4 before it makes a check. Until then each went on & failed: 244 of the 996 checks of
                             hrprotect-e2e.sh, on the machine of that inspection. The Engine's four suites are the Engine's to stop.
                             Such a machine is not one to run these on as it is. The Purple Team runs them in its test cell, on a
                             computer whose kernel allows it, & NCR-0034 says what it does where the kernel does not.
  /DATA & /var/www/html      contained-install.sh mounts memory over both, & stops with 66 where either is not a folder. An empty
                             one is enough, & nothing is written to it.
  A tree that is root's      Each tool run by root refuses a tree another account could write, or one beneath a folder another
                             account owns. The message checker gives up root, so every account must be able to read the tree.
  An account named www-data, ClamAV & unshare
                             Said beside each tool that needs one. A tool that lacks ClamAV or unshare says what it skipped.

Seen at v1.0.1, with a file that fails standing where bwrap is, for one run of the runner alone: each of the three printed the line
& exited 4, hrprotect-e2e.sh & hrprotect-stop-as-systemd.sh with no other line, & hrprotect-upgrade.sh beneath the heading of its
first section. No machine that restricts namespaces has run them since the change. WHAT v1.0.1 ADDS TO WHAT IS NOT CHECKED says so.


WHAT HAS BEEN RUN AT v1.0.1.

Each was run against the tree of the commit that holds this file, written out by  git -c tar.umask=022 archive , with PHP 8.3.6,
bubblewrap 0.9.0 & ClamAV 1.5.5. ENGINE was the HRProprietary Engine's v5.1.7, its commit c86ccaa. EARLIER was the tree of v1.0.0.
The status notes of the release name the commit & say when each was run.

  test_hrprotect_check-cli.php         285 checks, every one passed.
  test_hrprotect_coverage-cli.php      270 checks, every one passed.
  test_hrprotect_schedule-cli.php      148 checks, every one passed.
  test_hrprotect_scan-cli.php          316 checks, every one passed.
  test_hrprotect_events-cli.php        304 checks, every one passed.
  test_hrprotect_detach-cli.php        242 checks, every one passed.
  hrprotect-suites.sh, ten rounds      ALL PASSED. 310 suite runs in 10 round(s), with 39580 checks counted from the suites' own last lines.
  hrprotect-e2e.sh                     1030 checks, every one passed, with ENGINE named.
  hrprotect-stop-as-systemd.sh         92 checks, every one passed, in each of three runs.
  hrprotect-upgrade.sh                 158 expectations, every one met, with the tree of v1.0.0 as the repository holds it, & 158 with
                                       it as the release of v1.0.0 was handed over. The two differ in one line of the CHANGELOG.
  hrprotect-mutate.py --lines          1703 mutants. 1584 killed, 119 survived, & each of the 119 is explained.
  hrprotect-mutate.py --guards         172 mutants written by hand, every one killed.
  hrprotect-plant.py                   20 faults, every one caught. 2 controls, both held. Each of the 10 tools passed before its first
                                       fault & again after its last.
  hrprotect-plant.py, its own proof    The five entries of hrprotect-faults-check.json each came out as it says it must, & it exited 1.

The six suites are 1,565 checks. One round of hrprotect-suites.sh is those & twenty five of the Engine's, 2,393 checks, which is 3,958.

The Engine's own, each from the root of the tree.

  The four checkers of Documentation/Build each pass: engine-check.py, engine-check.sh, engine-doccheck.py &
  engine-messages-cli.php. The last holds 711 warnings & 173 errors to the catalogue, & counts 148 apart.
  Twenty five suites of Documentation/Build/Tests are 2,393 checks, & every one passed, in each of the ten rounds. Four of them ran
  inside contained-install.sh. test_folders-cli.php says that eight of its checks were not made, because no web server is in the
  runner, & test_listener-cli.php & test_pdf_pages-cli.php each make one check, which holds an application with no listener & no
  pages to saying so. The six the runner leaves out are named in THE TOOLS.
  check_adoption.py passes against ENGINE. adopt.sh, run against a copy of the tree, ends in that check & leaves every byte of the
  copy as it was.
  engine-approvals.py --check exits 1 with 33 findings, & none is a fault of the tree's. 27 are dependencies nobody has audited, one
  more than at v1.0.0, because the record of the ScanCore pipeline names PHP Zlib now. 6 are approvals it calls OFFPOLICY, each
  current through 01/01/2028, as at v1.0.0. From v1.0.1 the Purple Team's own approval_check.py holds the records to its register
  as well, as its SOP-008 asks, & the status notes say what it printed.

WHAT v1.0.1 CHANGES IN THE TESTS.

v1.0.1 changes no command of HRProtect's. It brings the tree to the Engine's v5.1.7, & hardens two pipelines. The Engine renamed
its four checkers & its approvals tool at v5.1.7, & brought eleven suites. Its tests were finished after the Owner's freeze.

  hrprotect-suites.sh              Places the Engine's eleven new suites. Four are run inside contained-install.sh, as each asks. Four
                                   are left out by name with test_limits-cli.php & test_starter-cli.php, because each stops from this
                                   root, & the runner stops where the tree holds what one of them tests. A round is 31 suite runs
                                   where it was 24. Before this a round ended  NOT ALL PASSED. 8 of 35 suite runs did not exit 0.
  The six unit suites              Five lift what the kernel's file functions call from the Engine's v5.1.7: temporaryPathBeside() in each
                                   of the five, & createFileWithoutFollowing() as well in test_hrprotect_events-cli.php &
                                   test_hrprotect_detach-cli.php. As v1.0.0 had them, each of the five stops with status 4 against
                                   this tree & names the function it lacks, which was seen again with v1.0.0's five put into a copy of
                                   the tree. Each of the five carries v1.0.1 on its first line. test_hrprotect_coverage-cli.php lifts
                                   no function that calls either, did not change & keeps the stamp it had. No check changed, & each
                                   has the count it had.
  test_quarantine-cli.php          The Engine's, changed here with Change 17. It lifts the kernel's createFileWithoutFollowing(), makes one
                                   long path in a folder only root can change, where it made it in a folder another account owns, & gains
                                   one check, that nothing is made in a folder another account could replace. 177 checks.
  hrprotect-e2e.sh                 Part 26 is new, with 34 of its checks: the log ScanCore wrote, as it is read back. A file of the script's
                                   own stands where ScanCore.php is, & its header says what that file does. The part that was 26 is 27.
                                   1030 checks, where it had 996. It stops with a reason where its installation can build no sandbox.
  hrprotect-upgrade.sh             Written again, for the upgrade to v1.0.1 from v1.0.0. Its header lists its eight sections. It holds
                                   what is true of this pair & was not of the last: no setting is added, so the config.php of v1.0.0
                                   is used as it is & a repair writes nothing, & the way back is refused to -fp & is made by hand,
                                   with the two commands README.md gives, which it reads there before it runs them. What it held of
                                   v0.0.9 is in THE RECORD OF v1.0.0. It stops with a reason as hrprotect-e2e.sh does.
  hrprotect-stop-as-systemd.sh     Stops with a reason as hrprotect-e2e.sh does. Nothing else changed, & it has the 92 checks it had.
  hrprotect-plant.py               Runs test_quarantine-cli.php, which makes ten tools, & names the Engine's two checkers as the Engine
                                   names them from its v5.1.7.
  hrprotect-faults.json            Nine faults & the two controls are v1.0.0's, to the byte. Eight of v1.0.0's are written again under a
                                   name of v1.0.1's: F100-02 is F101-01, F100-04 is F101-11, F100-06 is F101-02, F100-10, F100-11 &
                                   F100-12 are F101-03, F101-04 & F101-05, F100-14 is F101-06 & F100-15 is F101-07. Seven of them named
                                   text that moved, & F100-04 named a name the checker no longer misses, as the runs found. The three
                                   of the upgrade are other faults than they were, because the upgrade is another. Three are new:
                                   F101-08 for Change 17, F101-09 for Change 18 & F101-10 for the runner of the suites.
  check_adoption.py                Lets a file of a pipeline hold a change that is marked ur & recorded, reads the mark of a suite that
                                   was changed, & leaves an approval record to the Purple Team's records.
  adopt_error_descriptions.py      Reads engine-doccheck.py. The old name is a wrapper from the Engine's v5.1.7, which runs the whole
                                   check where it is read.

WHAT THE RUNS OF v1.0.1 FOUND. Each was fixed, & none was left as a note.

  IN THE TREE.

  Every command warned that two halves of the manifest named PHP Zlib. The Engine declares it from its v5.1.7, & HRProtect's half
  still did. hrprotect-e2e.sh caught the warning at the first candidate, & HRProtect's half no longer names it.

  The header of the config.php the release carries read v1.0.0, though the file gained a comment of the Engine's. It & HRProtect's
  half of the template read v1.0.1. $ConfigVersion is v1.0.0 still, because no setting was added.

  IN THE TESTS & TOOLS.

  The stand-in of part 26 of hrprotect-e2e.sh looked at the name it was handed, which for a scan of a folder is the folder a set of
  files was staged in. So the scan of four files together left every log as it was, & three checks failed that should have passed.
  It looks inside a folder it is handed now. A scan of one file was right from the first.

  Two expectations of the new hrprotect-upgrade.sh were wrong the first time. One held that a file put back is root's & 0600. It
  goes back with the owner & the mode it had, & the test now gives the file a mode of its own first & holds the restore to it. The
  other held the installation that was moved out to the whole tree, & the tree holds .github, which -fp installs nowhere.

  F100-04 was not caught. It takes makeWorkFolder out of the doc checker's list, & the checker passed with it out, because two
  suites the Engine brought in its v5.1.7 define a stand-in of that name, & the checker takes a function any PHP file of the tree
  defines for defined. The planter said NOT CAUGHT, which is what it is for. F101-11 takes out withoutRefusedFormats, which no
  suite defines, & is caught. The reconciliation record tells the Engine's maintainer what the checker counts.

  F101-03 named a line the upgrade test does not print for it. A config.php whose stamp is behind is refused by nothing while no
  setting is missing, so -fp installed the release with the fault in it, & what failed was the repair, which offered to move the
  stamp. The fault is caught, by 6 of the test's expectations, & names the first of them.

  The five unit suites v1.0.1 changed still read v1.0.0 on the Engine's v5.1.5 on their first line, & this file said that each of
  the six lifts two more functions of the kernel's. Three lift one more, two lift two more & one is as it was. Both were found by
  reading the documents against the tree while the full pass of the second candidate ran. Each suite carries its release now, this
  file says what each lifts, & the full pass was begun again on the commit that holds both.

WHAT v1.0.1 ADDS TO WHAT IS NOT CHECKED.

  An installation of v0.0.9 or earlier brought straight to v1.0.1. hrprotect-upgrade.sh begins at v1.0.0.
  The three installing tests on a machine that restricts user namespaces, since they were given their stop. The stop was seen with a
  file that fails standing where bwrap is, & not on such a machine.
  The four suites of the Engine's that install, on such a machine. Each is the Engine's to stop there.
  A machine whose PHP lacks mbstring or xml. Every machine this build has run on has both.
  Of how the Quarantine pipeline makes a file, what test_quarantine-cli.php does not try. The Engine's own test_kernel-cli.php holds
  the kernel function the pipeline calls, createFileWithoutFollowing(), & passes from this root.
  Of how ScanCore's log is read back, what part 26 of hrprotect-e2e.sh does not try. It tries a link, a pipe & a second name, each
  put where the log was once ScanCore had ended. The Engine's suites lift the kernel function the pipeline calls there,
  readFileWithoutFollowing(), for the functions that call it, & no suite holds it alone.
  The planter's faults are the twenty that were declared. A tool here can still pass a fault nobody thought of.


THE RECORD OF v1.0.0. Everything from here to THE RECORD THROUGH v0.0.9 is as v1.0.0 wrote it, & names each tool & each fault as it
was named then. hrconvert2-check.py & the three beside it are engine-check.py & the three beside it from v1.0.1.

WHAT HAS BEEN RUN AT v1.0.0.

Each was run against the tree of the commit that holds this file, written out by  git -c tar.umask=022 archive , with PHP 8.3.6,
bubblewrap 0.9.0 & ClamAV 1.5.5. ENGINE was the HRProprietary repository at its commit 5775f81, which is the Engine's v5.1.5.
EARLIER was the tree of v0.0.9. The status notes of the release name the commit & say when each was run.

  test_hrprotect_check-cli.php         285 checks, every one passed.
  test_hrprotect_coverage-cli.php      270 checks, every one passed.
  test_hrprotect_schedule-cli.php      148 checks, every one passed.
  test_hrprotect_scan-cli.php          316 checks, every one passed.
  test_hrprotect_events-cli.php        304 checks, every one passed.
  test_hrprotect_detach-cli.php        242 checks, every one passed.
  hrprotect-suites.sh, ten rounds      ALL PASSED. 240 suite runs in 10 round(s), with 36220 checks counted from the suites' own last lines.
  hrprotect-e2e.sh                     996 checks, every one passed, with ENGINE named.
  hrprotect-stop-as-systemd.sh         92 checks, every one passed, in each of three runs.
  hrprotect-upgrade.sh                 153 expectations, every one met, with the tree of v0.0.9 as the repository holds it, & 153 with
                                       it as the release of v0.0.9 held it, which is without the two paths v0.0.9 retired.
  hrprotect-mutate.py --lines          1703 mutants. 1584 killed, 119 survived, & each of the 119 is explained.
  hrprotect-mutate.py --guards         172 mutants written by hand, every one killed.
  hrprotect-plant.py                   17 faults, every one caught. 2 controls, both held. Each of the 9 tools passed before its first
                                       fault & again after its last.
  hrprotect-plant.py, its own proof    The five entries of hrprotect-faults-check.json each came out as it says it must, & it exited 1.

The six suites are 1,565 checks. One round of hrprotect-suites.sh is those & eighteen of the Engine's, 2,057 checks, which is 3,622.

The Engine's own, each from the root of the tree.

  The four checkers of Documentation/Build each pass: hrconvert2-check.py, hrconvert2-check.sh, hrconvert2-doccheck.py &
  hrconvert2-messages-cli.php. The last holds 678 warnings & 172 errors to the catalogue, & counts 138 apart.
  Eighteen suites of Documentation/Build/Tests are 2,057 checks, & every one passed, in each of the ten rounds. test_limits-cli.php
  stops from this root & test_starter-cli.php is not for an application's root, as at v0.0.9, & the runner leaves both out by name.
  check_adoption.py passes against ENGINE. adopt.sh, run against a copy of the tree, ends in that check & leaves every byte of the
  copy as it was.
  hrconvert2-approvals.py --check exits 1 with 32 findings, & none is a fault of the tree's. 26 are dependencies nobody has audited.
  6 are approvals it calls OFFPOLICY, each current through 01/01/2028, because it holds an approval to expiring on 1 January of
  the year after it was given & these were renewed in December for the year after next. The maintainer has that on record.

WHAT v1.0.0 CHANGES IN THE TESTS.

v1.0.0 changes no command of HRProtect's. It brings the tree to the Engine's v5.1.5 & to the quality system HonestRepair works by,
which is the Purple_Team repository. That system has every tool that gives evidence for a release kept in the product's own
repository, declared, registered & run by its own command, & has every such tool shown to fail.

  WHERE EACH FILE OF THE ARCHIVE WENT. The archive was HRProtect-v0.0.9-tests, with two folders.

  tests/test_check.php, test_coverage.php, test_schedule.php, test_scan.php, test_events_app.php & test_detach.php
                                   test_hrprotect_check-cli.php, _coverage, _schedule, _scan, _events & _detach, in this folder.
  tests/e2e.sh                     hrprotect-e2e.sh.
  tests/stop_as_systemd.sh         hrprotect-stop-as-systemd.sh.
  tests/upgrade_to_v009.sh         It was hrprotect-upgrade-to-v009.sh in a candidate of v1.0.0, & is in the tree of no release.
                                   hrprotect-upgrade.sh stands for it. The record below names it for what was run at v0.0.9.
  tests/mutate.py, mutate_guards.json & mutate_explained.txt
                                   hrprotect-mutate.py, hrprotect-mutate-guards.json & hrprotect-mutate-explained.txt.
  tests/README.txt                 This file, from THE RECORD THROUGH v0.0.9 on.
  adoption/                        Documentation/Build/Adoption, each file under the name it had.

  WHAT CHANGED IN WHAT CAME.

  Every file                       Names every other by the name it has in the tree. Nineteen lines of code changed for that: the line that
                                   points at this file, in nine files, & ten lines of names in hrprotect-mutate.py. No check & no
                                   expectation changed in the move. The header of each names v1.0.0 & the Engine's v5.1.5.
  The six suites                   The last line of each names the suite as its file is named, as test_hrprotect_check where it said
                                   test_check, so that a count can be traced to the tool that gave it.
  test_hrprotect_events-cli.php    One check held $ConfigVersion to v0.0.9, typed in, & failed the moment v1.0.0 was stamped. It reads the
                                   version out of protectCore.php now & holds config.php & the template to it. The suite is still 304 checks.
  hrprotect-mutate.py              It runs each suite with PHP's memory limited to 512M, & a suite that asks for more is ended with its
                                   mutant, as one that runs past two minutes is. Each of the six passes with 64M.
  check_adoption.py                A file that is the Engine's but for its marks is held to the Engine's text with every mark put in. It was
                                   held with every mark taken out of both, so a pin that had lost its r passed. A file HRProtect changed
                                   is held to no text of the Engine's, so each pin it holds is held alone, to a mark. It leaves
                                   Documentation/SECURITY.md & SECURITY.txt out, which are each repository's own.
  hrprotect-e2e.sh                 Part 25 is new, with 14 of its checks: the sandbox a scan runs its scanner in, as root builds it. A file
                                   of the script's own stands where each scanner is, & its header says what that file does. The part
                                   that was 25 is 26.

  WHAT IS NEW.

  hrprotect-upgrade.sh             The upgrade from v0.0.9. Its header lists its eight sections. It holds what v0.0.9 did that v1.0.0 does
                                   not: the Engine v5.1.0r, & an Environment Core that fetches a branch named master for -u=edge.
  hrprotect-suites.sh              The runner of the suites, for the ten rounds.
  hrprotect-plant.py, hrprotect-faults.json & hrprotect-faults-check.json
                                   The planter, its faults & its own proof.
  sync_engine.py                   What brought the Engine's own files from v5.1.0 to v5.1.5.

  WHAT LEFT.

  hrprotect-upgrade-to-v009.sh     It held the upgrade to v0.0.9 from v0.0.7 or v0.0.8: two paths retired, eight settings added, & a way back
                                   that -fp refused. None of that is true of the release it would now end at. What it held is in the record
                                   below, & nothing in the tree runs it. An installation of v0.0.8 or earlier is brought to v0.0.9 first.

WHAT THE RUNS OF v1.0.0 FOUND. Each was fixed, & none was left as a note.

  IN THE TREE.

  The repository held thirteen files v0.0.9 had retired. Resources/Cores & Resources/ScanCore were named in the contract of v0.0.9 & left
  out of its release. The repository kept them, because that release was unpacked over a working copy, which takes nothing away. The
  Engine's code checker reports 31 findings on that tree, every one of them from those files, & none on this one, which holds neither.

  The contract's comment on $Verbose said that every log entry is printed at a terminal. The kernel repeats warnings & errors there,
  & nothing else. The comment says so now. No setting changed.

  IN THE TESTS & TOOLS.

  A check with a version typed into it, in test_hrprotect_events-cli.php, as above. It was the one check of the six suites that the
  stamp failed. The mutation runner met it first, because it runs every suite against the tree as it is before it changes anything.

  check_adoption.py passed a pin that had lost its mark, as above. The Engine would have refused that file at the next command.
  It passed one again once engine.php was a file HRProtect changed, because it held such a file to no text of the Engine's. F100-06
  was seen to pass it there, & is caught now.

  sync_engine.py, as it was first written, marked every line of a stamp's shape, comments among them. Its own proof failed for two
  files of the Engine's v5.1.0, & named both. The rule marks the first such line of a file & no other. Handed a folder that was not
  a copy of the base, it ended partway, at the first file it could not write. It looks at all four trees first now, & stops.

  A mutant can make a suite grow without bound. PHP gives a command no memory limit, so such a run took the memory of the whole
  machine, eight gigabytes here, before its two minutes were up, & the kernel ended it. The run went on, & the mutant was counted
  killed, which it is. hrprotect-mutate.py gives each suite 512M now, so PHP ends such a run itself, in seconds.

  A tree written out of git under a umask of 002 is one its group can write. Root refuses to run it, with the Engine's error 28008,
  & the MODES rule of check_adoption.py reports its files. THE TOOLS says how a tree is written out, & every run above was made so.

WHAT v1.0.0 ADDS TO WHAT IS NOT CHECKED.

  An installation of v0.0.8 or earlier brought straight to v1.0.0. hrprotect-upgrade.sh begins at v0.0.9.
  The refusal of -fp from an earlier tree that lacks code, which the upgrade test of v0.0.9 held. Going back from v1.0.0 meets none. The
  Engine's own test_install-cli.php holds the rule it comes from, & passes from this root.
  -u, at all. Nothing here reaches a network. hrprotect-upgrade.sh reads the address -u=edge fetches out of the installed Environment
  Core, & the Engine's test_install-cli.php holds what is fetched, with HRProtect's repository named, in its Part 17.
  The sign in the Engine hardened at its v5.1.5, through HRProtect. HRProtect signs nobody in. The Engine's test_userkeys-cli.php
  passes from this root.
  A listener, accounts & workflows. HRProtect offers none of them, & Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt says what the
  Engine does where one is switched on all the same.
  The planter's faults are the seventeen that were declared. A tool here can still pass a fault nobody thought of.
  Of the sandbox a scan builds, what part 25 of hrprotect-e2e.sh does not try. It tries three settings beneath /proc/sys, with each
  scanner, as root. A sandbox another account builds, & anything else a tool in one might reach, it does not look at.


THE RECORD THROUGH v0.0.9.

WHAT HAS BEEN RUN, & WHAT HAS NOT.

Everything here has been run against the tree of HRProtect-v0.0.9-complete-r6.tar, inside the Engine's containers, with PHP 8.3.6.
What follows is the last run of each, against the bytes that were handed over. This file was written after them, & nothing reads it.

  test_hrprotect_check-cli.php         285 checks, every one passed.
  test_hrprotect_coverage-cli.php      270 checks, every one passed.
  test_hrprotect_scan-cli.php          316 checks, every one passed.
  test_hrprotect_detach-cli.php        242 checks, every one passed.
  test_hrprotect_events-cli.php    304 checks, every one passed.
  test_hrprotect_schedule-cli.php      148 checks, every one passed.
  hrprotect-e2e.sh                 982 checks in under two minutes, every one passed, with the Engine's own tree named.
  hrprotect-upgrade-to-v009.sh     164 expectations, every one met, with the tree of HRProtect-v0.0.8-complete-r2.tar named first,
                               & 164 with the tree of HRProtect-v0.0.7-complete-r5.tar named first.
  hrprotect-stop-as-systemd.sh     92 checks in about half a minute, every one passed, in each of three runs. In none of them did the
                               signal end the command that reads ClamAV's version. It did once, in the 177 runs that this build
                               stopped with ClamAV.
  hrprotect-mutate.py --lines      1703 mutants in thirty five minutes. 1584 killed, 119 survived, & each of the 119 is explained.
  hrprotect-mutate.py --guards     172 mutants written by hand in seven & a half minutes, every one killed.

The six suites are 1,565 checks.

The Engine's own, each from the root of the tree.

  The four checkers of Documentation/Build each pass: hrconvert2-check.py, hrconvert2-check.sh, hrconvert2-doccheck.py &
  hrconvert2-messages-cli.php. The last holds 673 warnings & 172 errors to the catalogue, & counts 138 apart.
  Eighteen suites of Documentation/Build/Tests are 2,031 checks, & every one passed. test_limits-cli.php stopped, & test_starter-cli.php
  is not for an application's root. WHAT v0.0.9 CHANGES IN THE TESTS says why of each.
  Documentation/Build/Adoption/check_adoption.py passes. Documentation/Build/Adoption/adopt.sh, run against the tree, left every byte of it as it was.

NOTHING HERE HAS RUN UNDER A systemd THAT IS RUNNING. No unit HRProtect writes has been loaded, enabled or started by one.
Nothing here has been run anywhere but in this build's own workspace, & none of it on a machine that matters.
What nothing here runs at all is listed last, under WHAT IS NOT CHECKED.


WHAT v0.0.9 CHANGES IN THE TESTS.

v0.0.9 brings HRProtect to the HRProprietary Engine as its maintainer distributes it, v5.1.0. The Engine took HRProtect's test library,
its two runners & four of its suites at its v4.3.1, & carries them in Documentation/Build/Tests. So this folder is smaller than it was.

  WHAT LEFT THIS FOLDER, & WHAT STANDS FOR IT IN THE TREE.

  tests/testlib.php            Documentation/Build/Tests/testlib-cli.php. Each suite here loads it from the tree it is handed to test.
  tests/contained.sh           Documentation/Build/Tests/contained.sh.
  tests/contained-install.sh   Documentation/Build/Tests/contained-install.sh.
  tests/test_events.php        Documentation/Build/Tests/test_events-cli.php, with test_events_engine-cli.php beside it.
  tests/test_events_load.php   Documentation/Build/Tests/test_events_load-cli.php.
  tests/test_kernel.php        Documentation/Build/Tests/test_kernel-cli.php, with test_kernel_without_engine-cli.php beside it.
  tests/test_quarantine.php    Documentation/Build/Tests/test_quarantine-cli.php.
  tests/check_messages.php     Documentation/Build/hrconvert2-messages-cli.php, which is one of the Engine's four checkers.
  tests/upgrade_from_v006.sh   Nothing. It was written for one pair of releases, v0.0.6 & v0.0.7, & each of those has its own Engine.
  tests/upgrade_from_v007.sh   Nothing, for the same reason. hrprotect-upgrade-to-v009.sh is the one for this release, & begins at v0.0.7
                               or at v0.0.8.

  The Engine carries twenty suites. Eighteen are run from the root of HRProtect's tree, as Documentation/Build/Tests/README.txt says, &
  each passes there. test_limits-cli.php needs the Identify pipeline, which HRProtect does not adopt, & stops. test_starter-cli.php is
  the acceptance test of the Engine's own Starter, & is run from the Starter's assembly & from nowhere else.

  WHAT CHANGED IN WHAT STAYED.

  Every suite            Loads the Engine's library from the tree it is handed, & is run inside the runner that tree carries.
                         A suite that lifts folderIsHeldForRoot() lifts the kernel's findAccountDatabaseEntry() & identifyRunningAccount()
                         with it, which that function asks from the Engine's v4.3.3.
  test_hrprotect_coverage-cli.php & test_hrprotect_check-cli.php
                         Each holds the example Documentation/ABOUT_COVERAGE.txt shows to what is printed with the versions the tree
                         ships, & reads each version out of the file that declares it. Until v0.0.9 the versions the document showed
                         were typed into each suite, & were HRProtect's own. The parts each suite stands in keep the versions they had.
  test_hrprotect_schedule-cli.php  Sections 9 to 13, & the scan's own checks of section 14. Its sections 1 to 8 held the Engine's timer functions,
                         & are the Engine's test_schedule-cli.php now. The sections here keep their numbers. 148 checks, where it had 333.
  test_hrprotect_coverage-cli.php  Part 2b is new: a pipeline the Engine does not offer. What keeps a pipeline back, as pipelineShortfall() says it,
                         by a tool, by an approval, by a record that cannot be read & by both. The row of a scanner that is the default,
                         of one that is off & of the quarantine. A name a record gave that is not fit to print, & one that is long.
                         What scannerShortfall() hands a scan. --probe, which hands such a scanner no file. A Pipeline Core that is
                         not loaded. The Engine's pipelineMayBeOffered() is a stand-in, & a check sets what it answers.
                         verifyGlobals() leaves the four globals of the event record alone, which are the Engine's now.
  test_hrprotect_scan-cli.php      Section 25c: a scanner that is installed & not offered refuses the scan that names it, is left out of a scan
                         with every scanner, with a warning that says why, & is told from one that is not installed.
                         Who a command is refused to is asked of the kernel's identifyRunningAccount(), which is a stand-in there.
  test_hrprotect_events-cli.php  The Event Core is read from Resources/Engine/Cores. -v says not offered of a default scanner an approval
                         keeps back, with the reason scannerShortfall() hands it. No row of HRProtect's section is the Event Core's.
  test_hrprotect_detach-cli.php    A row asks the Engine's pipelineMayBeOffered(), which is a stand-in that offers every pipeline.
  hrprotect-e2e.sh             Runs inside the Engine's contained-install.sh. The starter kit it may be handed is the Engine's own tree,
                         whose files carry no lineage mark, so each is refused by a pin.
                         Section 6b is new: a scanner stopped at the Engine's time limit. A file this script writes stands where
                         ScanCore.php is. It is ScanCore, but that it never finishes a file of a megabyte or more. With a limit of
                         three seconds the file is not read in full, the file beside it is judged, the scan exits 3 & keeps the event,
                         no scanner is left running, & ScanCore is put back & compared with the tree's.
                         Section 24f is new: dependency approvals. The day each approval expires on is changed in the installed
                         records. Current, lapsed & not required, & then required: a scan refused, coverage not whole, the row of
                         Documentation/ABOUT_COVERAGE.txt held to the letter, -v, & the event of a check on a schedule.
                         Five checks that were here expect FAILED in front of a row of -v that failed, as the Engine writes it from
                         its v5.1.0, & one check of section 24f does.
                         No count of warnings depends on the day it is run.
  hrprotect-upgrade-to-v009.sh  New. It is handed the tree of v0.0.7 or of v0.0.8, & the tree of v0.0.9. The earlier release is installed
                         & used. A copy of v0.0.9 whose contract retires nothing is refused. v0.0.9 is installed over the earlier
                         release from its own tree, & reads what that release kept. The config.php of the earlier release is put
                         back, refused, repaired & used. The earlier release is refused over v0.0.9, & installs once Application
                         has been moved out of the data location by hand. v0.0.9 is installed once more. Last, v0.0.9 is unpacked
                         over an installation of the earlier release, where -fp takes away the two paths the contract names
                         & nothing else. Its header lists the nine steps.
  hrprotect-stop-as-systemd.sh  As it was, but for the runner it must be inside & for its last check. It held that the log of a run
                         that was stopped has no error. Documentation/ABOUT_SCANNING.txt has said since v0.0.2 that a pipeline
                         may log its error 502 where a signal reaches its scanner, & the check allows that one now & counts it.
  hrprotect-mutate.py          Changes protectCore.php & nothing else. The Event Core, the Quarantine pipeline & what HRProtect had added to
                         the kernel & the Engine are the Engine's own, with the Engine's own suites, & HRProtect no longer changes the
                         Engine's code to prove them. The word --only, which chose a file, is gone.
  hrprotect-mutate-guards.json  172 mutants written by hand, where it held 238. 68 left: 66 of the kernel, the Engine, the Workflow Core
                         & the Quarantine pipeline, & 2 of claimPrivateFolder(), which left protectCore.php for the Engine. One was
                         given the text its line has from v0.0.9. Two are new: each has scannerShortfall() answer nothing, so that
                         a scanner the Engine does not offer is called not installed again, which no rule of hrprotect-mutate.py makes.
  hrprotect-mutate-explained.txt  What it explains of protectCore.php, in 117 lines where it held 184. Of the 70 that left, 67 explained
                         mutants of files that are the Engine's, 2 of functions that left protectCore.php for engine.php, & 1 of a
                         line the handler of commands no longer has. Three are new, each the first value of a variable of
                         pipelineShortfall() or scannerShortfall(), & one names a variable by the name it has from v0.0.9.
  Documentation/Build/Adoption/check_adoption.py  Written again. It held a tree to a starter kit by version. It holds one to the Engine's own tree by
                         lineage mark now, & to eight rules, which its header lists. Twenty faults planted in copies of the tree,
                         one at a time, each failed it.
  Documentation/Build/Adoption/adopt.sh        Runs the Engine's own add_to_engine_documents.py, which the Engine took from this folder at its v4.3.2.
                         It gives the mode 0644 to the one document the Engine distributes as a file that may be executed.
  Documentation/Build/Adoption/engine_document_additions.txt
                         Thirteen additions to ten documents, where v0.0.8 made twenty one to ten. The Engine's own documents hold
                         most of what v0.0.8 added. What is new among the thirteen is in ABOUT_DEPENDENCIES.txt, ABOUT_EVENTS.txt,
                         ABOUT_QUALITY_CONTROL.txt & Build/Tests/README.txt.


WHAT THE RUNS OF v0.0.9 FOUND.

Each was fixed. None was left as a note.

In the tree.

  --app-coverage called a scanner ready that no scan could run. With --Require Current Dependency Approvals-- TRUE the Engine runs no
  pipeline whose record lacks a current approval, from its v5.1.0. HRProtect asked only whether a pipeline's tools were installed, so
  its row said ready, coverage was whole & the command exited 0, while --app-scan was refused & told the scanner was not installed.
  It was found by a probe written to see what a lapsed approval does to a scan, before any check of it existed. As the records are
  shipped the setting alone does it, on any day, because the record of the ScanCore pipeline names four dependencies nobody has
  audited. The setting ships FALSE. Part 2b of test_hrprotect_coverage-cli.php, section 25c of test_hrprotect_scan-cli.php & section 24f of
  hrprotect-e2e.sh hold it. The same sections of hrprotect-e2e.sh, run against the tree as it was before the change, fail sixteen checks.

  Two protection pages were HRProtect's own of v0.0.8, where the Engine has one template from its v4.3.1. Documentation/Logos/index.html
  had been carried over from the folder of v0.0.8 by mistake, & Documentation/Build/Adoption/check_adoption.py found it once it compared every file.
  Resources/Contract/index.html is the Starter's now as well.

  Documentation/CODING_CONVENTIONS.txt could be executed, as the Engine distributes it, where the reconciliation file said HRProtect
  carries it as 0644. It was seen where the modes of the tree were listed before the last runs, & every partial of v0.0.9 up to
  complete-r4 carries it as 0755. Documentation/Build/Adoption/adopt.sh sets its mode now, & Documentation/Build/Adoption/check_adoption.py holds the mode of every file.

  The header of the error catalogue said HRProtect's errors follow the Engine's at the end of the file. They stand where their numbers
  put them, since the Engine numbers three Cores above them, & the line says so.

  Three documents said that -fp takes two paths away from an installation of v0.0.8, & were written before an upgrade had been made.
  Run from a tree of its own, which is how README.md has it run, -fp replaces the installation whole & takes nothing away. What the
  contract names is what lets v0.0.9 install at all, because the Engine installs no tree that lacks code the installation holds.
  -fp takes the two away where v0.0.9 was unpacked over the installation. README.md, the changelog & the notes say what was found.

  No document said that the way back is refused. -fp from the tree of v0.0.8 exits 1 over v0.0.9 & changes nothing, by the same rule,
  because v0.0.9 holds code v0.0.8 lacks. v0.0.7 over v0.0.8 was never refused, because the two hold the same code files.
  README.md says how the way back is made by hand, & hrprotect-upgrade-to-v009.sh holds the refusal & the way back.

  Two sentences said too much of the setting, in README.md & in the reconciliation file, in every partial up to complete-r5. They
  said that no scan runs with --Require Current Dependency Approvals-- TRUE. What is refused is every scan with ScanCore, which is
  the default scanner. A scan that names ClamAV runs, & a scan with every scanner runs with ClamAV alone, while the approvals
  ClamAV's record holds are current. It was seen where the documents were read again before the last runs, & then tried.

  The new section of Documentation/ABOUT_COVERAGE.txt stood in the middle of the section before it, in every partial up to
  complete-r5, so five paragraphs about the two timers were beneath the heading of the approvals. It follows that section now.

In the Engine. Each is entered in Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt.

  The Engine's documentation checker found 38 faults from HRProtect's root, each a name the documents cite that an application which
  carries part of the pipeline library does not define. It finds 38 from the root of the Engine's own Starter as well, & not the
  same 38. Change 13 names the twenty six.

  The Engine's message checker called 104 warnings stale, each of a pipeline HRProtect does not carry. Change 14 has a block counted
  apart wherever its files are, & Change 15 is a suite for the checker, which had none.

  One line of HRProtect's own was stale as well. The catalogue spelled out  neither quarantine nor report  where the call joins one
  thing, & the checker lets a thing a call joins stand for two words at most. The line names <ACTIONS>.

In the tests.

  The first port of four suites stopped where folderIsHeldForRoot() was lifted, because the kernel's own from its v4.3.3 asks
  identifyRunningAccount(), which the suites did not lift. Each lifts it now.

  Four faults meant for the message checker were never planted, because a backslash was lost between a shell & PHP. The script that
  plants them is Python now, & all eighteen fail the suite.

  A first mutation run of v0.0.9 was ended at 250 of 1703 mutants when the workspace was shut down. Nothing was taken from it,
  & the run was made again from the beginning.

  The first whole mutation run left four survivors with no reason beside them & two reasons that explained nothing. Each of the
  four is the first value of a variable that is given another before it is read, three of them in the two new functions, & each
  has its reason in hrprotect-mutate-explained.txt. One of the two reasons named a variable by the name it had until v0.0.9, & the other
  explained a line the handler of commands no longer has.

  test_hrprotect_coverage-cli.php & test_hrprotect_check-cli.php each failed one check once Documentation/ABOUT_COVERAGE.txt had been written again.
  Each held the document's example to parts whose versions were typed into the suite, 0.0.2 & 0.0.3, which the document shows as
  5.0.1, 4.3.1 & 4.3.1r now. Each reads the versions out of the tree for that check, so a later release has nothing to type.
  With one version in the document made wrong, by hand, in a copy of the tree, each fails that check & no other.

  The first run of the mutants written by hand could not make three of them. Two break claimPrivateFolder(), which is the Engine's
  now, & left the file. One breaks a line of resolveScanners() that v0.0.9 changed, & was given the text the line has now.

  One expectation of hrprotect-upgrade-to-v009.sh was wrong the first time. It held that -v of the earlier release counts no check
  that failed, after a path had been set for its schedule where systemd is not running, which is one. It holds what -v says after
  a -fp that was refused to what it said before, to the letter.

  hrprotect-stop-as-systemd.sh failed one check in the first of four runs. It held that the log of a run that was stopped has no
  error, & the log held error 502 of the ClamAV pipeline, which called ClamAV missing, too old or unusable. The pipeline asks
  ClamAV for its version before each run, & the signal had ended that command. Documentation/ABOUT_SCANNING.txt has said since
  v0.0.2 that a pipeline may log 502 where a signal reaches its scanner, so the check was the thing at fault, & had passed in
  every earlier release by the moments its signals happened to fall on. It allows that one error now, counts it & fails for any
  other. With the warning of a stopped scan made an error of HRProtect's own, by hand, in a copy of the tree, it fails.
  The run itself ended as a stopped run does each time, with status 3. HRProtect raises no error of its own for a scanner a
  signal ended, & Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt hands the pipeline's wording to the Engine's maintainer.


WHAT WAS RUN AT v0.0.8.

Everything in the tests folder of v0.0.8 was run against the tree of HRProtect-v0.0.8-complete-r2.tar, inside the containers, with PHP 8.3.6.
This section, & every section below it to WHAT IS HERE, is as the release it names wrote it. Each names files as they were then.
What follows is the last run of each, against the bytes that were handed over.

  test_hrprotect_check-cli.php         283 checks, every one passed.
  test_hrprotect_schedule-cli.php      333 checks, every one passed.
  test_hrprotect_coverage-cli.php      230 checks, every one passed.
  tests/test_events.php        440 checks, every one passed.
  test_hrprotect_events-cli.php    302 checks, every one passed.
  tests/test_events_load.php   17 checks, every one passed.
  tests/test_kernel.php        170 checks, every one passed. 172 with the starter kit named.
  tests/test_quarantine.php    173 checks, every one passed.
  test_hrprotect_scan-cli.php          309 checks, every one passed.
  test_hrprotect_detach-cli.php        242 checks, every one passed.
  hrprotect-e2e.sh                 921 checks in under eighty seconds, every one passed, with the starter kit named.
  tests/upgrade_from_v007.sh   110 expectations, every one met, with the tree of HRProtect-v0.0.7-complete-r5.tar named first.
  tests/upgrade_from_v006.sh   46 expectations, every one met, by the pair of releases it is written for, which are the trees of
                               HRProtect-v0.0.6-complete-r3.tar & HRProtect-v0.0.7-complete-r5.tar. It is as it was.
  hrprotect-stop-as-systemd.sh     92 checks in half a minute, every one passed.
  hrprotect-mutate.py --lines      2765 mutants in forty-four minutes. 2574 killed, 191 survived, & each of the 191 is explained.
  hrprotect-mutate.py --guards     238 guards in thirteen minutes, every one killed.

The three checks of Documentation/Build, tests/check_messages.php & Documentation/Build/Adoption/check_adoption.py each pass. They only read.

NOTHING HERE HAS RUN UNDER A systemd THAT IS RUNNING. No unit HRProtect writes has been loaded, enabled or started by one.
Nothing here has been run anywhere but in this build's own workspace, & none of it on a machine that matters.
What nothing here runs at all is listed last, under WHAT IS NOT CHECKED.


WHAT v0.0.8 ADDS TO THE SUITES.

v0.0.8 has systemd ask which parts of HRProtect are watching, & keeps an event of a part that stopped. No file of the Engine changed.
HRProtect gained --app-coverage-scheduled, a second timer, one setting, a row of coverage & three kinds of event.

  test_hrprotect_check-cli.php       New. The eight functions of a check of coverage on a schedule, which are the tree's own. What may be
                             written down. Writing it, to the byte at the limit, & where the scan folder is not root's alone.
                             Reading it back: forty files that hold no record & are not believed, a record cut where it is
                             read, & a folder, a link & a second name where the file goes. Where the check stands as a part,
                             by where its timer stands, & what a row that is ready says to root, & to nobody else, where no
                             check has written anything down. What changed between two checks. What is said, logged & kept of each
                             change, & of a check with no earlier one. The command, to the letter, with the example & the two
                             sentences of Documentation/ABOUT_COVERAGE.txt held to it. That the events are kept before the
                             record is written: its stand-in for noteEvent() keeps what coverage.state held as each event
                             was handed over. What is watching, the Event Core & systemd are stand-ins. The record is a real
                             file in a real folder beneath the scratch folder.
  test_hrprotect_detach-cli.php      Section 14: --app-coverage-scheduled with every function of coverage real, the real scan folder &
                             the real lock. A first check, a check while a scan holds the lock, a scan beside what a check
                             wrote down, a schedule that begins to watch, stops & begins again, paths emptied under an enabled
                             timer as an upgrade empties them, a scanner switched off & one taken out of the contract, the
                             timer of the check itself, what is typed after the command, a scan folder that is not root's
                             alone, & a check whose timer runs & which has written nothing down.
                             Every list of rows section 11 expects gained the row of the check.
  test_hrprotect_schedule-cli.php    Section 9 expects two timers, & holds the service & the timer of the check to the letter: the four
                             directives that confine it, no status but 0 a success, & hourly. Where  systemd-analyze verify
                             works it is handed those two units, with one that is wrong beside them so that the check is seen
                             to fail.
  test_hrprotect_coverage-cli.php    The row of the check, which is a stand-in here: where it comes in the list, what whole means with
                             it, where what a check writes down is kept, & the lines of the help.
  test_hrprotect_events-cli.php  What -v says of the check. Part 11d: the real Event Core keeps, lists & shows each of the three
                             kinds, a first check of 80 parts, of which a list of an event holds 64, & text that is long.
  test_hrprotect_scan-cli.php        Section 24c: the handler of commands knows --app-coverage-scheduled, hands it what was typed &
                             whether --probe was, & runs it for nobody but root.
  hrprotect-e2e.sh               Section 24c, with the installed tree: -v, the help & the setting; a first check, its event & what
                             it writes down; a check that finds nothing changed; a value, --probe & an account that is not
                             root; the quarantine switched off & on again; the Quarantine pipeline & then the Event Core made
                             to be not installed, by one file moved out & back; a record that is no record; a check started
                             with the few variables systemd gives a unit; a check while the lock of a scan is held;
                             --setup --install-service with two schedules; a calendar nobody can read; a config.php that lacks
                             the setting, repaired; a release installed over this one, which is no first check; & a repair of
                             the config.php the tree carries, which writes nothing.
                             Section 24d: the check confined by hand, as its unit is by systemd, with the same looks made
                             outside the confinement so that each is seen to fail; a part that stops watching, found from
                             inside it; & the installation hidden from the command, which PHP then cannot open.
                             WHAT IS NOT CHECKED says how far that goes.
                             Section 24e: two checks at one moment, & what -v tells an account that is not root.
  tests/upgrade_from_v007.sh New. v0.0.7 is installed & used, with two settings of its own & one run on its schedule that finds a
                             threat. v0.0.8 is installed over it from its own tree. What v0.0.7 quarantined, recorded & wrote
                             down of its run is still there, the first check is one with no earlier check & one more event in
                             the record v0.0.7 began, & the config.php of v0.0.7 is put back, refused by number, repaired & used,
                             with every other setting as v0.0.7 had it. Then v0.0.7 is installed over v0.0.8, as somebody going
                             back does it: it reads events of kinds it does not keep, & leaves what a check wrote down where it
                             is, through a scan as well. Then v0.0.8 once more, whose next check compares with its last.
                             It failed 32 of its 110 expectations when it was handed v0.0.7 twice.
  hrprotect-mutate.py            test_hrprotect_check-cli.php is among its suites. From v0.0.8 a rule changes one reach of a timer for the
                             other, confined for host & host for confined, which no rule did. It makes 2765 mutants.

hrprotect-mutate-explained.txt gained fourteen lines beneath seven reasons, each marked From v0.0.8.
hrprotect-mutate-guards.json holds 238 mutants written by hand, where it held 234. Three of the 234 changed the line that lists the
commands, which v0.0.8 changed, & could no longer be made. A fourth changed a line of the scan that the new command now holds as
well, so its text was in the file twice. Each was given text that is there once. Four are new: one takes --app-coverage-scheduled
out of the list of commands, one has the handler hand it nothing of what was typed, one has it not told that --probe was typed,
& one has the check hand each scanner a file.
Documentation/Build/Adoption/errors_block.txt & Documentation/Build/Adoption/engine_document_additions.txt gained what v0.0.8 adds to the Engine's documents.
tests/testlib.php, tests/test_events.php, tests/test_events_load.php, tests/test_kernel.php, tests/test_quarantine.php,
tests/contained.sh, tests/contained-install.sh, tests/check_messages.php, hrprotect-stop-as-systemd.sh, tests/upgrade_from_v006.sh
& the four scripts of the adoption folder are as they were in the folder of v0.0.7.


WHAT THE RUNS OF v0.0.8 FOUND.

Each was fixed. None was left as a note.

In the tree.

  No run found a fault in the code v0.0.8 added or changed. That is said plainly because it is unusual, & because nothing here
  has been run under a systemd that is running, which is where this release does its work. One was found without a run.

  The row of the check said ready of a check that had never looked. It is ready where its timer is enabled & running, & a unit
  that fails each time it is started leaves its timer running. A confined unit that cannot see its installation is such a unit,
  & its row said that it looks at every part without being asked. It was seen while section 24d of hrprotect-e2e.sh was written,
  which hides /DATA from the command & sees PHP leave with 1. The row is still ready there, because a timer enabled a minute
  ago has not failed, & it now says to root that no check on a schedule has written down what it saw, & why.
  test_hrprotect_check-cli.php & section 14j of test_hrprotect_detach-cli.php hold it.

  One sentence of Documentation/ABOUT_COVERAGE.txt was wrong. It said a check writes two small files in the data location.
  It writes three things there: what it saw, the event record & the log. It was read again while the confined run of
  hrprotect-e2e.sh was written, which asks what a check needs to reach.

  A probe that repaired config.php twice in a row had the second repair refused, with error 32002, because the Engine names
  the backup it takes first to the second. Nothing was changed. It is entered in Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt,
  under what the Engine assumes about an application.

In the tests.

  The first run of hrprotect-mutate.py over the eight functions v0.0.8 added made 201 mutants & killed 180. Of the 21 that survived,
  7 wanted a check, & each has one in test_hrprotect_check-cli.php. 14 alter nothing a suite could see, & are in hrprotect-mutate-explained.txt.
  Six of the 7 were one kind: text longer than 1000 bytes, which is cut where it is said & which no check had handed over.
  That is the kind most of the 16 of v0.0.7 were, & it was left out again. The seventh was where a record is cut as it is
  read: a record that is whole at 65537 bytes is not believed, & no check had made one to the byte.

  No rule of hrprotect-mutate.py changed the word that decides whether the unit of a timer is confined, so applicationTimers() was
  changed in one place, which is a number. A rule now changes confined for host & host for confined. It made five mutants, in
  applicationTimers() & in two functions of the Setup Core, & test_hrprotect_schedule-cli.php killed each.

  Four of the 234 mutants written by hand could no longer be made, which a script found before a run was begun. Three changed
  the line that lists the commands. The fourth changed a line that is in the file twice from v0.0.8, & a mutant whose text is
  not there exactly once is not made. Each of the eight that were changed or added was made by hand in a copy of the tree,
  & a suite failed on each, before the whole run.

  The first whole run of hrprotect-mutate.py --lines was stopped by hand at 2350 of 2761 mutants, to make way for the change to
  the row. What is given at the top is a whole run begun afterwards, against the tree that was handed over.

  Whether the events are kept before the record is written is something no rule changes, because it is the order of two lines.
  So the record was written first, by hand, in a copy of the tree. Three checks of test_hrprotect_check-cli.php failed on it & one of
  test_hrprotect_detach-cli.php.

  Ten expectations of v0.0.7 had not been brought up to v0.0.8, in test_hrprotect_coverage-cli.php, test_hrprotect_schedule-cli.php &
  test_hrprotect_scan-cli.php: lists of rows that lacked the row of the check, & one timer where there are two. test_hrprotect_events-cli.php
  & test_hrprotect_detach-cli.php each stopped, as each is made to, at a function v0.0.8 added that neither had a stand-in for.
  Three checks of hrprotect-e2e.sh held coverage as v0.0.7 printed it. The first run of each found each.

  Two new checks of test_hrprotect_check-cli.php were wrong the first time it was run. They asked that the words "stopped watching"
  be nowhere in what a check prints, & the line that says no part has stopped watching holds them.

  A new check of test_hrprotect_schedule-cli.php handed the Engine a calendar it was meant to refuse, & the Engine believed it, because
  where systemd-analyze is not found it believes any calendar made of the characters a calendar may hold. The check was given
  one with a character no calendar holds.

  Nine new checks of hrprotect-e2e.sh failed the first time section 24c was run, & each was a check that was wrong. One counted
  every warning the log gained across a check that warns of nothing, & the Engine gives every command of a terminal one warning.
  The rest followed from one line that took the block of the new setting out of a config.php which a repair had already
  written, & a repair adds a setting beneath a comment of its own, so there was no such block to take out.

  One new expectation of tests/upgrade_from_v007.sh was wrong the first time. It held the count of events across a scan.

What was sent to systemd's own tools. systemd-analyze 255 is installed where this was built, & systemd is not running there.
It found nothing to fault in hrprotect-coverage.service or hrprotect-coverage.timer, & faulted the unit that was made wrong to
see that it would.


WHAT v0.0.7 ADDS TO THE SUITES.

v0.0.7 puts a scan on a schedule. The Engine gained a timer of an application's own, which is Change 10 of
Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt, & HRProtect gained --app-scan-scheduled, two settings & a row of coverage.

  test_hrprotect_schedule-cli.php    New. Sections 1 to 8 are the Engine's half: the name a timer may have, a calendar, the record a
                             provider answers with, the provider, the two units to the letter, writing them, installing them,
                             & asking systemd where a timer stands. Sections 9 to 13 are HRProtect's half: the timer it asks
                             for, the paths it reads, what is written down of a run, the row of coverage, & the command.
                             systemd is a stand-in throughout. exec() answers what a check set, & may run one command for real,
                             systemd-analyze calendar, which only reads. One check hands the two units HRProtect's timer is
                             written as to  systemd-analyze verify , where that works here, with a unit that is wrong beside
                             them, so that the check is seen to fail. A unit is written only beneath the scratch folder.
                             A scan is a stand-in in this suite, so nothing is scanned by it.
  test_hrprotect_detach-cli.php      Section 13: --app-scan-scheduled with the real scan, the real lock & the real folders. Two paths
                             that are clean, a file that is not, an entry that is refused, a path that is gone, the lock held
                             by another, a scan of the run asked to stop & one sent TERM, & what coverage says after each.
                             Every list of rows section 11 expects gained the row of the schedule.
  test_hrprotect_coverage-cli.php    The row of the schedule, which is a stand-in here: where it comes in the list, what whole means
                             with it, that --probe hands it nothing, & that what the command prints is still the example in
                             Documentation/ABOUT_COVERAGE.txt.
  test_hrprotect_events-cli.php  Part 11b: what -v says of the schedule, off, ready, detached, unable & refused, & that a schedule
                             that is off is listed with what is switched off.
  test_hrprotect_scan-cli.php        Section 24b: the handler of commands knows --app-scan-scheduled & hands it what was typed.
                             Two checks of section 25, that a scan says it was told to stop & the next scan forgets it.
  hrprotect-e2e.sh               Section 24b, with the installed tree: -v, --app-coverage & the help; a run with no path, with a
                             value typed, with two paths one of which holds a threat, with an entry & a path that cannot be
                             scanned, & with the lock held; a run started with the few variables systemd gives a unit; a run
                             whose every process is sent TERM, as systemd sends it when a service is stopped;
                             --setup --install-service & -fp where systemd is not running; a calendar nobody can read;
                             a config.php of v0.0.6 repaired; & a release installed over this one, which empties the
                             schedule, with the config.php that was in use put back by hand.
                             The helper that asks whether a scan is running was wrong from the day it was written, & is
                             corrected. WHAT THE RUNS OF v0.0.7 FOUND says how.
  tests/upgrade_from_v006.sh New. v0.0.6 is installed & used, & v0.0.7 is installed over it from its own tree, as an
                             administrator does it. What v0.0.6 quarantined & recorded is still there, the config.php
                             of v0.0.6 is kept, put back, repaired & used, & --setup --install-service leaves with
                             status 1 from v0.0.6 & 0 from v0.0.7, which is Change 11 of the Engine seen to matter.
                             It failed 15 of its 46 expectations when it was handed v0.0.6 twice.
                             Handed the tree of HRProtect-v0.0.5-complete-r2.tar first, it met 45, & the one it did not
                             is the one that names v0.0.6. So v0.0.7 installs over either.
  hrprotect-stop-as-systemd.sh   New. One run on a schedule after another is sent TERM in every process, the scanner in its
                             sandbox with them, a little later each time, with each scanner. Each run must leave with
                             status 3, say why, write its report & what it wrote down, & leave nothing behind.
                             Handed v0.0.6, which has no such command, it finds no run to signal & fails.
  hrprotect-mutate.py            --lines also changes the three functions the Engine gained & the six the Setup Core gained.
                             A suite that lifts a function into a namespace is counted as lifting it. A function a list names
                             that its file does not hold stops the run.

hrprotect-mutate-explained.txt gained eighteen lines beneath eight reasons, each marked From v0.0.7.
hrprotect-mutate-guards.json holds 234 mutants written by hand, where it held 232. Two of the 232 changed the line that lists the
commands, which v0.0.7 changed, & could no longer be made. Each was given the line as it is now. Two are new: one takes
--app-scan-scheduled out of that list, & one has the handler hand it nothing of what was typed.
tests/testlib.php, tests/test_events.php, tests/test_events_load.php, tests/test_kernel.php, tests/test_quarantine.php,
tests/contained.sh, tests/contained-install.sh & tests/check_messages.php are as they were in the folder that followed v0.0.6.


WHAT THE RUNS OF v0.0.7 FOUND.

Each was fixed. None was left as a note.

In the tree.

  A unit that is a link would have been replaced. writeApplicationTimer() handed both units to the kernel's
  writeFileWithoutFollowing(), which puts a file it writes in the place of whatever held its name. An administrator masks a unit by
  putting a link to /dev/null where it was, so --setup --install-service would have taken a mask away without a word.
  Neither unit is written now where either is a link, & the timer fails to install with a warning. No check had failed for it.
  It was seen while reading what a survivor of hrprotect-mutate.py left unasked. Section 14 of test_hrprotect_schedule-cli.php holds it.

  A notice of a path was cut twice where it was printed. An entry of --Scheduled Scan Paths-- longer than 1000 bytes is cut where
  its notice is made, & runScheduledScanCommand() cut the whole notice again as it printed it, so a terminal showed less than
  the log held. A survivor of hrprotect-mutate.py showed that no check asked.

In the tests.

  hrprotect-e2e.sh asked whether a scan is running by looking for "is running" in what --app-scan-status prints. "No scan is running."
  holds those words as well, so the answer was always that one was. Each of its four waits for a scan to end lasted its whole
  two minutes, which is why the script took eleven, & its check that a scan was still running could not fail.
  It was found when a new check asked that no scan be running, & failed. The helper now looks for the sentence of a scan that is
  running, the script takes seventy seconds, & every check that follows a wait passes without the two minutes it used to be given.

  Three expectations of v0.0.6 had not been brought up to v0.0.7. Two lists of rows in test_hrprotect_coverage-cli.php lacked the row of
  the schedule, & test_hrprotect_events-cli.php named the version of config.php that v0.0.6 required. Their first run found each.

  test_hrprotect_schedule-cli.php stopped itself once, as it is made to, where a new check installed two timers & had not planned for
  systemd to be told. Nothing was run. The check was given its answer.

  The first run of the 232 mutants written by hand could not make two of them, & left with status 1 for it. Both changed the
  line that lists the commands, which gained --app-scan-scheduled. A line that changes takes its mutants with it.

  The first run of hrprotect-mutate.py over the fifteen functions v0.0.7 added made 393 mutants & killed 359. Of the 34 that survived,
  16 wanted a check, & each has one in section 14 of test_hrprotect_schedule-cli.php. 18 alter nothing a suite could see, & are in
  hrprotect-mutate-explained.txt. The 16 were mostly one kind: text longer than 1000 bytes, which is cut where it is said & which no
  check had handed over. Two were a heading that a repair could have printed twice or not at all, one was what PHP remembers of
  a path, & one was the 0 systemd writes for no next run, which 00 is not.

What was sent to systemd's own tools. systemd-analyze 255 is installed where this was built, & systemd is not running there.
It read each calendar it was handed, refused the two that are no calendar, found nothing to fault in hrprotect-scan.service
or hrprotect-scan.timer, & faulted the unit that was made wrong to see that it would.


WHAT THE REST OF protectCore.php WANTED.

This is the work that followed v0.0.6, & it is tests only. Until v0.0.6, hrprotect-mutate.py changed by rule what each version had added
to protectCore.php, & the scan itself was proven by guards broken by hand. v0.0.6 changed every line of every function of
protectCore.php that a suite lifts, once: 1356 mutants, of which 266 survived that nothing explained. Each was read then.
This is what became of each.

  It was done a function at a time, 34 functions. A function was done when every mutant of it had been run again & none survived
  that is not explained. Then every mutant of everything was run again together, which is the run given above.
  203 of the 266 showed a check to be missing. 127 checks were written for them, & each of the 203 is killed.
  63 alter nothing a suite could see. Each has its reason in hrprotect-mutate-explained.txt, in twelve blocks marked After v0.0.6.
  None of the 266 showed a fault in the code.

  What the 203 held nothing of, in kinds:
    What a command prints. --app-scan-status, the summary a scan ends with, what --app-restore & --app-purge say & what -v says
    of the scanners were each held by a few words found somewhere in what was printed. A column could move, a heading could be
    lost & a line could be printed beneath the wrong kind of finding. Each is held to the letter now.
    Text longer than 1000 bytes. Nothing handed a long path, name, notice or reason to the calls that cut one before it is shown
    or written down. Every such call is handed one now.
    Which kind of entry a line of the log is. A warning was found by its words, & would have been found as an ordinary entry.
    What only a fault brings about. A folder that cannot be listed, a name that is something else at the second look, a disk with
    no room, a report that cannot be written, a count that cannot be written as JSON, a handler that cannot be set. Each is made
    to happen, by what is on the disk or through a stand-in.
    The far side of a limit. A state of 1048576 bytes, a job of 65536, a request to stop of 64, a batch of one file or of one
    byte, fifty notes. Each was held from one side, or from neither.
    How long a command waits. A command that waits for a worker, or for a scan to stop, was held to having waited about long
    enough. It is held now to how many times it waits & for how long each time.
    What is handed on. A scan that could not be started in the background is handed to the event record in three places, & two
    of them were only read to be there. Each is run now, & what it hands on is held.

  One of the 203 is the check the last reading of v0.0.6 found missing: walkScanTarget() forgets every path PHP has resolved before
  it looks at each name of a folder, & nothing else does between one file & the next. Section 25j of test_hrprotect_scan-cli.php has PHP
  remember the folder as leading elsewhere while the first file is looked at, & the second file is still read.

  The 266 were first counted as 200 checks & 66 reasons. Five moved as the work was done. Four that were read as altering nothing
  have a check after all, because a stand-in sees what a run cannot: how long each of the two waits is, that a job names its
  scanner as sanitize() left the name, & that a process which began in the first tick of the clock is still a scan's own. One went
  the other way: 33 bits shifted off the number of a device leave what 32 leave, because Linux hands PHP one of 32 bits.

  What a check now holds as it is, & nobody decided. Each is Justin's to decide, & a check is all that would have to change:
    An identifier typed with a slash names what the identifier names without it. sanitize() takes the slash away before the
    identifier is looked at. --app-restore ID/, --app-purge ID/, --app-scan-stop ID/ & the command line of a worker all do it.
    The name of a scanner is the same: --app-scan PATH al/pha scans with alpha.
    -v says OPEN TO ANOTHER ACCOUNT of a plain file, root's alone, that is where one of HRProtect's folders should be. The row
    is right to fail. Its words are not exact.

  What it changed in hrprotect-mutate.py:
    --rest is gone. --lines changes every line of every function of protectCore.php that a suite lifts, without being asked,
    & runs the suites that lift each. A run takes forty-four minutes now, where it took fifteen.
    A reason is stale only where the run made its mutant & the mutant did not survive, or where the run changes every line of
    its function & made no such mutant. Before, a run of one file or of one function would have called every reason for another stale.

  What the runs of this work found. None of it is in the tree:
    The 44 checks of section 12 of test_hrprotect_detach-cli.php passed the first time they were run, & every mutant they were written for
    was killed the first time. The 83 checks before them were written & run in batches. Whatever failed the first time in a batch
    was put right as it was found, & no list of it was kept, so none is given here. Two things were written down:
    One reason was given to the wrong one of two survivors that are the same change to one line of applicationVersionReport().
    It was found & put right before that function's run passed.
    test_hrprotect_events-cli.php could not stand in for scannerIsInstalled(), because the library stands in only for a function that
    exists, & that suite had none. It defines one that stops the suite unless a check answers for it.
    The whole run of hrprotect-mutate.py --lines was begun three times. Twice it was stopped in its first two minutes, to correct what a
    comment in hrprotect-mutate.py & one in test_hrprotect_scan-cli.php said, so that what was run is what is handed over.
    A partial was not sent before two of the batches were run, which it should have been. One was sent before each batch after that.


WHAT THAT ADDS TO THE SUITES.

  test_hrprotect_coverage-cli.php    1 check more, of what verifyGlobals() sets that a scan reads.
  test_hrprotect_events-cli.php  22 checks more. Part 10d, a scan folder that will not go. Part 11b, what -v says of the scanner a scan
                             uses where none is named & of what is done with a file. Part 11c, what --app-restore & --app-purge
                             say & log, to the letter.
  test_hrprotect_scan-cli.php        60 checks more, in sections 25a to 25k. Names & the record of a scan. How far a scan is, & a request to
                             stop. Scanners. What can be scanned. The kind of a filesystem. Staging one file. What a scan says of a
                             file it found. A set that is judged. The walk, & the walk with a call of PHP's own stood in for.
                             The handler of commands.
  test_hrprotect_detach-cli.php      44 checks more, in sections 12a to 12k. The command line of a worker. What a scan writes down. A signal
                             to end. The folders a scan works in. Its report. What it prints as it ends, to the letter. A scan of a
                             long path. A scan started in the background, & its worker. --app-scan-status, to the letter.
                             --app-scan-stop.
  hrprotect-mutate.py            As above.
  hrprotect-mutate-explained.txt 63 more are explained, in twelve blocks marked After v0.0.6.

tests/testlib.php, tests/test_events.php, tests/test_events_load.php, tests/test_kernel.php, tests/test_quarantine.php, hrprotect-e2e.sh,
hrprotect-mutate-guards.json, tests/contained.sh, tests/contained-install.sh, tests/check_messages.php & the adoption folder are as they
were in HRProtect-v0.0.6-tests-r6.tar.


WHAT v0.0.6 FOUND.

v0.0.6 is what came of the work that followed v0.0.5: a change by rule to every line of what the four earlier suites test, which
until then was proven only by guards broken by hand. It was done a file at a time, & every mutant that survived was read.

  The Quarantine pipeline. The first run made 274 mutants, & 89 survived. 65 were checks that were missing, & each has one now,
  in sections 18 & 19 of tests/test_quarantine.php. 24 alter nothing & are explained. One of the 24 showed a fault all the same.
  It changed the count of bytes a copy back had made, & nothing read that count. A file that is copied back out of the quarantine
  was not held to the length of the file kept. PHP takes a read that fails partway for the end of a file, so a copy that came out
  short would have been called put back, & what the quarantine kept of the file would have been removed.
  restoreQuarantinedFile() now removes such a copy & leaves the file in the quarantine. That is v0.0.6, & the pipeline is v0.0.3.

  What the 65 held nothing of, in kinds. A notice was held by one word of it, so two reasons that share that word were one.
  A record was refused for some of its fields & not for each. A refusal was held only by its being one, whichever guard made it.
  Nothing made a copy fail, a name change between two looks at it, or the account be anything but root, so no guard against any
  of those had ever been seen to work. One of them stands between a file whose owner has no name on the host & a setuid file of root's.

  The kernel & the Engine. 151 mutants of the functions HRProtect added or changed, & 24 survived. 6 were in openFileWithoutFollowing(),
  of which HRProtect changed two words, & that function is left to the guards written by hand. 10 were checks that were missing, &
  each has one now, in tests/test_kernel.php & section 17b of tests/test_quarantine.php. 8 alter nothing & are explained.

  The rest of protectCore.php. 1356 mutants in thirty minutes, & 266 survived that were not explained. Each was read. None showed a
  fault in the code. They were not dealt with in v0.0.6, & the run that made them was asked for by a word of its own,  --rest .
  WHAT THE REST OF protectCore.php WANTED, above, is what became of each of them & of that word.

  THREE REASONS THAT WERE WRONG. hrprotect-mutate-explained.txt holds, for each mutant that survives, the reason it alters nothing. Three of
  those reasons said that fopen() hands a name to the system as it was written, so that clearstatcache(TRUE) & clearstatcache(FALSE) are
  the same thing to whatever opens a file afterwards. That was assumed. It was never measured, & it is false. One of the three is from
  v0.0.3, & was in every tests folder handed over since. It was found while the reasons for the rest of protectCore.php were being written.
  Measured on this PHP: it keeps the path it last resolved a name to, for 120 seconds unless it is set otherwise. fopen(),
  file_get_contents(), hash_file() & file_put_contents() go where the name last led, a file one of them makes by its whole path is made
  there, & realpath() answers from it. lstat(), stat(), scandir(), chdir(), link(), unlink(), rename(), mkdir(), touch(), chmod() &
  lchown() go where a name leads now. clearstatcache(TRUE) forgets every path. Forgetting one path forgets nothing above it or below it.
  clearstatcache(FALSE) forgets none. PHP forgets every path whenever it renames or unlinks anything itself.
  No file of the tree is wrong for it, & none changed. The tree passes TRUE wherever it forgets, & where it opens a file a caller
  named it holds the open file to what lstat() said of it. What it meant for the tests:
    The reason from v0.0.3 hid a check that was missing. readEventDay() forgets the path of a day before it opens it, & that is the only
    thing that does. tests/test_events.php now has PHP remember a day as leading to another file, & the day is read as the file it is.
    The two reasons from v0.0.6, for nine calls in the Quarantine pipeline & two in the kernel, are written again, one call at a time.
    Each call is one of two guards: another has forgotten the same path before anything is opened. Section 20 of tests/test_quarantine.php
    hands the pipeline a file PHP remembers as leading elsewhere. Each of the eleven mutants passes it. Its two checks were proven by
    changing more than one call at once, by hand: a restore then says a file is not as it was, & a file that is copied in is refused.
    tests/test_kernel.php measures all of the above on the PHP that runs it, so that it is never assumed again. unlink() alone was
    measured by hand, because a suite removes nothing.
    Ten of the survivors of the rest of protectCore.php that were read as altering nothing are calls of clearstatcache(), read on the
    reason that was wrong. They were read again, one call at a time. Nine alter nothing. One is a check that is missing: the call before
    the scan looks at each name of a folder is the only one that forgets between one file & the next.

How the checks that were missing were written:

  tests/testlib.php lifts a function into a namespace as well as beside everything else. PHP looks for a function that is called
  without a namespace in the caller's own namespace first. So a suite defines a stand-in there for one function the lifted code
  calls, PHP's own included, & the code under test, unchanged by a byte, calls the stand-in. A hook then does what the check needs
  at that moment: it swaps a file for another between the look at it & the opening of it, answers that a copy failed, or says the
  account is not root. It is how each guard against a race is seen to work without a race.

  The library's rememberElsewhere() makes PHP remember a path as leading somewhere else. What is at the name is set aside, a link takes
  its place while PHP resolves it, & another process, mv, then moves the link away & what was there back. It must be another process,
  because PHP forgets every path when it renames anything itself. A PHP that is set to remember no path is not misled by any of it,
  & each check that uses it holds the PHP that runs it to whichever it is.

What the runs of v0.0.6 itself found:

  The eight suites, the three checks of Documentation/Build, hrprotect-e2e.sh, hrprotect-mutate.py --lines & --guards each passed the first time
  they were run against the tree with its version changed. No check of hrprotect-e2e.sh held a notice that lost the space at its end.
  That was before the three reasons above were found wrong. The suites were then changed, & everything but hrprotect-e2e.sh was run again.
  Of the eight checks added then, two were wrong the first time they were run, & neither showed a fault in the tree. One held that
  lchown() had changed an owner by reading it back, & PHP answered from what lstat() had last learned of the file. One made the file
  of a day that a check further down makes a pipe of.
  The change to readEventDay() that had survived every run since v0.0.3 is killed by the check written for it.
  The machine these were run on shut down once while hrprotect-mutate.py --lines was running, at 1200 of 1355 mutants. Both runs of
  hrprotect-mutate.py were made again from the start, & what is given above is those.
  Earlier in v0.0.6, one reason that was ready for a survivor of the pipeline was wrong as well, & running it showed so: && for or in
  the line that names an owner raises a warning on a PHP without the posix functions. It has a check, 19g, & no reason.


WHAT v0.0.6 ADDS TO THE SUITES.

  tests/testlib.php          liftFunctionsInto(), standInFor(), hookedCall() & setHooks(). liftFunctions() is the first of them
                             with no namespace named, & lifts as it did. rememberElsewhere() & phpRemembersPaths().
  tests/test_quarantine.php  87 checks more. Section 17b, of the kernel's folder walk. Section 18, what the pipeline says &
                             keeps, to the letter. Section 19, what can only happen by a race or a fault, made to happen.
                             Section 20, a file PHP remembers as leading elsewhere.
  tests/test_kernel.php      15 checks more. 10 of runApplicationArgument() & startApplicationWorker(), & 5 that measure what
                             this PHP opens a file by.
  tests/test_events.php      1 check more, in part 11: a day PHP remembers as leading to another file.
  test_hrprotect_coverage-cli.php    No check more. The application it stands in for is 0.0.6 & the Quarantine pipeline 0.0.3, so that
                             what the command prints is still the example in ABOUT_COVERAGE.txt.
  hrprotect-mutate.py            --lines also changes the Quarantine pipeline & six functions of the kernel & the Engine. The suites
                             of a mutant of those are the suites that lift its function. --function, & eight more words
                             that are changed one for another: the four verdicts, the two states of a scan & the two actions.
                             It had --rest as well, which has gone since.
  hrprotect-mutate-explained.txt 32 more are explained, in seven blocks marked From v0.0.6. One reason from v0.0.3 is taken out,
                             because it was wrong & the mutant it explained is now killed.

test_hrprotect_events-cli.php, tests/test_events_load.php, test_hrprotect_scan-cli.php, test_hrprotect_detach-cli.php, hrprotect-e2e.sh, hrprotect-mutate-guards.json,
tests/contained.sh, tests/contained-install.sh, tests/check_messages.php & the adoption folder are as they were in
HRProtect-v0.0.5-tests-r3.tar.


WHAT THE RUNS OF v0.0.5 FOUND.

Every number & every sentence a new check expects was worked out from the code by hand before anything was run.
test_hrprotect_coverage-cli.php, test_hrprotect_scan-cli.php & test_hrprotect_events-cli.php passed the first time each was run against v0.0.5.
What did not go so:

  test_hrprotect_detach-cli.php stopped itself the first time. The function that says where a pipeline stands had been made three,
  because it had grown past the length at which a function returns a check, after that suite's part was written. The suite
  lifted one of the three out of the tree. It lifts all three now.

  hrprotect-e2e.sh failed 3 of its 647 checks the first time. Each of the 3 was a check that was wrong, & none was a fault in the code.
  Two held the sentence about flags as it read before v0.0.5. From v0.0.5 that sentence names --probe. test_hrprotect_scan-cli.php
  had been given the new sentence, & hrprotect-e2e.sh had not.
  One was new. It held that --app-scan-status does not say "is running" after --probe, & "No scan is running." says it.
  It holds that sentence now. Section 24 adds 106 checks, & the other 105 passed the first time.
  The second run passed every check.

  The first rule-based mutation run made 937 mutants. 872 were killed & 65 survived. 54 of the 65 were explained already.
  The other 11 were all in what v0.0.5 added, & each was read. Each is the first value of a variable that is given another
  before anything reads it, so each alters nothing a suite could see. Each is explained.
  No mutant showed a check that was missing, & none showed a fault in the code of v0.0.5.
  The second run had the same 65 survivors, each explained, & exited 0. No suite failed once & passed once in either.

  Each of the 232 mutants written by hand was killed the first time, the 12 new ones among them.

Reading for the tests found more than the runs did, all of it before the first partial was sent:

  The Engine keeps a pipeline whose pipeline.php is gone, because it loads a pipeline only when something is sent to it.
  So --probe loads the code of every pipeline that is no scanner, & a quarantine that could quarantine nothing is found.
  A scan refused the lock while --probe held it was told another scan was running. It is told which two things may hold it.
  --probe put off by a lock that is held would have exited 0, as if every scanner had been asked. It exits 3.
  --app-coverage probe, without the dashes, would have looked & tried nothing. A value that is typed is refused.
  A version was held to the pinned one as text. It is held as the Engine holds it, with a leading v & spaces taken off.
  A scanner another pipeline of its family provides ahead of it was called ready. No scan runs it, so it is off.
  printableText() cuts text at 1000 bytes only where it is asked to. Every text of coverage that is printed, logged or kept
  has a check with a value longer than that.


WHAT v0.0.5 ADDS TO THE SUITES.

v0.0.5 says which parts of HRProtect are watching. Each addition is marked where it stands.

  test_hrprotect_coverage-cli.php    New. The ten functions of coverage, with the Engine as a set of stand-ins: where a pipeline the
                             Engine kept stands & where one it did not, the Event Core, what --probe adds, what whole means,
                             how the parts are printed, & what the command prints, logs & exits with.
                             That nothing reaches a row, the terminal or the log with a control character in it, or longer
                             than the kernel's printableText() lets text be.
                             What --app-coverage prints of HRProtect as it is shipped is held to what ABOUT_COVERAGE.txt shows.
  test_hrprotect_scan-cli.php        Section 24. The command & its flag, as the kernel hands them over.
                             One check was changed, because the sentence about flags names --probe.
  test_hrprotect_events-cli.php  Part 10c. What a scan keeps of which parts were watching as it began: the answer, the note
                             where coverage was not whole, & the warning where the parts could not be listed.
                             What says which parts are watching is a stand-in there.
                             One check of Part 10 was changed, because a scan refused the lock is told what may hold it.
  test_hrprotect_detach-cli.php      Section 11. The same functions with the real lock, the real scan folder & a scanner that is
                             a stub. That looking runs nothing. That --probe holds the lock while a scanner has the file,
                             & leaves nothing. That it asks no scanner & removes nothing while the lock is held.
                             What a scan's report & its summary hold. Three stand-ins for what the Engine would say of
                             the pipelines, which every scan now asks.
  hrprotect-e2e.sh               Section 24. --app-coverage for real: as shipped, with --probe, with ClamAV's signature moved
                             away, with a pipeline detached & one refused, with the code of the quarantine moved away,
                             with the Event Core off & detached, with a folder of a scan open to another account, while
                             the lock is held, with a value typed, as another account, & what a scan's report holds.
                             The last section is 25 now.
  hrprotect-mutate.py            --lines also changes the ten functions of coverage by rule, & every line of the scan, its
                             record, the handler of commands & the globals that keeps, asks for or lays out which parts
                             are watching. test_hrprotect_coverage-cli.php is the first suite run against each.
  hrprotect-mutate-guards.json   12 mutants more, each one guard of coverage broken by hand. Two of the 220 were made again,
                             because v0.0.5 changed the line each is made of.
  hrprotect-mutate-explained.txt 11 more are explained, in one block marked From v0.0.5.

tests/test_events.php, tests/test_events_load.php, tests/test_kernel.php, tests/test_quarantine.php, tests/testlib.php,
tests/contained.sh, tests/contained-install.sh & tests/check_messages.php are as they were in HRProtect-v0.0.4-tests-r4.tar.

Documentation/Build/Adoption/errors_block.txt gains six warnings & has two entries corrected, & Documentation/Build/Adoption/engine_document_additions.txt gains what is
listed under THE ADOPTION SCRIPTS below. The other files of adoption are as they were.


WHAT THE RUNS OF v0.0.4 FOUND.

Every number a new check expected was worked out from the code by hand before anything was run.
test_hrprotect_scan-cli.php, test_hrprotect_detach-cli.php & hrprotect-e2e.sh passed the first time each was run against v0.0.4, the scans
with ClamAV's signature moved away among them: eleven runs of the scanners for thirty files beside ScanCore, & ten alone.
What did not go so:

  test_hrprotect_events-cli.php stopped itself the first time. noteScannerHealth() had been given a call of scanShouldStop()
  after that suite's part was written, & the suite had no stand-in for it. It has one now, & two checks of it.

  One check of hrprotect-e2e.sh was wrong & had passed by chance since v0.0.3. It held the version a repair gives a config.php
  to the application's version. A repair gives the version protectCore.php requires, & the two were the same number until
  v0.0.4. It was found by reading, before the run, & holds the right one now.

  The first rule-based mutation run made 663 mutants. 604 were killed & 59 survived. 46 of the 59 were explained already.
  The other 13 were all in what v0.0.4 added, & each was read.
    6 showed a check that was missing. Each has a check now, & each is killed.
    7 alter nothing a suite could see. Each is explained.

  What the 6 were, by what was not being checked:
    That a scan says fewer scanners judged a file where there was exactly one such file. The sentence was also wrong of
    one file, "1 were judged", & now reads "Fewer scanners than were asked for judged 1 of them."
    That the log names a target of great length cut at 1000 bytes where a scan ends.
    That a report which holds fifty notes is told no more, & that one which holds forty-nine is told one.
    That a tally with no count of runs is left as it is where a scanner is handed the file.
    That --app-scan-status reads what a scan of an earlier version wrote down, which holds no such count, as none.

  In that first run one mutant that is explained, & that alters nothing, was killed. A suite had failed against it once.
  Its two suites were run against it three times alone, & six times more with every processor kept busy. It was not killed
  again, & no run since has met a suite that failed once. What failed that once is not known, because the run did not keep what the suite said.
  The likeliest are the checks that time something: two of tests/test_events.php hold a file for three seconds & time a
  reader & a writer, & test_hrprotect_detach-cli.php times the scans it starts. That run was the first to put the two side by side.

  hrprotect-mutate.py --lines believed any one failure until then. A check that fails now & then could have killed a mutant it
  never looked at, & hidden a survivor, & nothing would have said so unless the mutant happened to be an explained one.
  It now runs a suite that fails a second time, as --guards always has. Only one that fails twice has killed anything, & one
  that fails once & passes once is named with what it said, kills nothing & fails the run. It also runs two suites at a time
  & no more where test_hrprotect_detach-cli.php is among them.
  That was then shown to work. In a copy, the first run against one mutant that alters nothing was made to fail. The run
  named it UNSTEADY, did not count it as killed & exited 1. Without the failure the same run exited 0.

No mutant showed a fault in the code of v0.0.4. Reading for the tests did: a scan that was being stopped would have handed a
scanner the file, & a scanner a signal had ended would have been set aside for the signal. Both were mended before the first run.


WHAT v0.0.4 ADDS TO THE SUITES.

v0.0.4 sets aside a scanner that is not working. Each addition is marked where it stands.

  test_hrprotect_scan-cli.php        Section 23. The file a scanner is handed, the count that is kept of each scanner, a scan whose
                             only scanner finishes nothing, a scan beside a scanner that works, that nothing which is
                             scanned can set a scanner aside, that a scan which is being stopped asks a scanner nothing
                             & blames none for a signal, & the exit status of a scan from what it counted.
                             Four more scanners that are stubs: dead, mute, accuser & fading.
                             A scan is named where a check names it, & a stand-in counts what a named scan writes down.
  test_hrprotect_detach-cli.php      Section 10. Whole scans through performScan() with a scanner that finishes nothing: the
                             exit status, what the scan wrote down, its report, its summary, the log & --app-scan-status.
  test_hrprotect_events-cli.php  Part 10b. The event of a scanner that was set aside, with another left & with none.
                             Part 10 gains three scans that set a scanner aside, a check of what the log is told, & a
                             target of great length. The tally gains Partial. Two more stand-ins, for the file a
                             scanner is handed & for whether a scan was asked to stop.
  hrprotect-e2e.sh               Section 23. Real scans with ClamAV's one signature moved out of its database folder, beside
                             ScanCore & alone, & again once it is back. The last section is 24 now.
                             One check of section 22 was wrong & passed by chance. It held the version a repair gives a
                             config.php to the application's version. A repair gives the version protectCore.php
                             requires, & from v0.0.4 the two are not the same number.
  hrprotect-mutate.py            --lines also changes probeScanner(), noteScannerHealth() & scanExitStatus() by rule, & every
                             line of the scan, its report, its summary & its status that the breaker touches.
                             A line two targets name is changed once & run against the suites of both.
                             A suite that fails is run a second time, & one that fails once & passes once kills
                             nothing & fails the run. Two suites at a time where test_hrprotect_detach-cli.php is among them.
  hrprotect-mutate-guards.json   36 mutants more, each one guard of the breaker broken by hand. Two of the 184 were made
                             again, because the breaker put a line between the two lines each was made of.
  hrprotect-mutate-explained.txt One line was made again, of the line in performScan() that v0.0.4 changed.
                             Seven more are explained, in three blocks, each marked From v0.0.4.

tests/test_events.php, tests/test_events_load.php, tests/test_kernel.php, tests/test_quarantine.php, tests/testlib.php,
tests/contained.sh, tests/contained-install.sh & tests/check_messages.php are as they were in HRProtect-v0.0.3-tests-r8.tar.

Documentation/Build/Adoption/errors_block.txt gains error 50006 & four warnings, & Documentation/Build/Adoption/engine_document_additions.txt what is listed under
THE ADOPTION SCRIPTS below. The other files of adoption are as they were.


THE FOUR EARLIER SUITES, MOVED.

tests/test_kernel.php, tests/test_quarantine.php, test_hrprotect_scan-cli.php & test_hrprotect_detach-cli.php are the suites of the same
names in HRProtect-v0.0.2-tests, moved onto tests/testlib.php. Each was made from the old one by exact replacements &
nothing else: where it works, how it begins a folder again, how it makes a name vanish, & how it starts a command.
No rm is left in any of them, & none reads a folder from what was typed. Each passed the first time it was run but
for one check of test_hrprotect_scan-cli.php, the one about /dev below.

What changed in them beyond where they work, each marked where it stands:

  test_hrprotect_scan-cli.php        One check was changed for v0.0.3. A scan is kept out of four folders of its own where it
                             was kept out of two, & a file is planted in the reports & in the event record to prove it.
                             Two were added for the same, that neither is scanned by naming it.
                             Four were added for the two commands of the event record, as the kernel hands them over.
                             One was changed for the container. /dev is a tmpfs there & not the devtmpfs a machine has,
                             so /dev/pts stands for a second filesystem the kernel fills.
                             Two were added, that its tmpfs could be mounted & unmounted.
  tests/test_quarantine.php  One was added, that its tmpfs could be mounted.
  test_hrprotect_detach-cli.php      One was added, that the other scratch folder could be made writable again.
  tests/test_kernel.php      None. The starter kit is now named as a folder, where its kernel.php was named.

In test_hrprotect_scan-cli.php & test_hrprotect_detach-cli.php the event record is switched off, as --Record Events-- FALSE switches it
off, & the functions that keep an event are the tree's own. test_hrprotect_events-cli.php has the record on.

The 184 mutants of hrprotect-mutate-guards.json are the table of the old hrprotect-mutate.py, read out of it without running it.
183 fit the tree as they were. One was made again of a line v0.0.3 changed, the list of commands.
Each breaks one guard. They are a thinner proof than hrprotect-mutate.py --lines gives the Event Core, which changes every
line by rule. The first time that was done to the Event Core, 81 of 534 changes went unnoticed. Nothing here says the
kernel's changes, the Quarantine pipeline or the scan would do better, & doing it to them is work that is still to do.


WHAT THE MUTATION RUNS FOUND.

A mutant is one small wrong change to the code. One that survives is a change no check noticed.
The first run made 534 mutants. 453 were killed & 81 survived, & each of the 81 was read.

  29 showed a check that was missing, or one that proved nothing. Each has a check now, & each is killed.
   9 were in three places no test could reach where they stood: which days are read, whether an open handle is of the
     file that was examined, & the identifier made where the host has no random bytes. Each place is a function of its
     own in the Event Core now, eventDaysBetween(), eventHandleIsOfPath() & lesserEventToken(). 7 of the 9 are killed.
     The other 2 alter nothing & are explained.
  43 alter nothing a suite could see. Each is explained.

What the 29 were, by what was not being checked:

  That no more than 10000 events are ever given. The check of it held 2500 events, so it held nothing.
  That an event at the end of a line too long to be one is not read as an event.
  That a list is read only where every entry in it is fit, & not only the first.
  That a line of 65537 bytes is never written & never read, & that one of 65536 is.
  That a Subject or a Detail five lists deep is kept without its fifth, & is not read where it has one.
  That an event kept in a file of one byte begins on a line of its own.
  That 3660 days is as far back as is looked, that a day is 86400 seconds, & that one event is given where one is asked.
  That one line that is not an event is told, & that nine days that could not be read are told as eight & one more.
  That an event is not kept, & a day not read, where no file handle is left, & that nothing else fails.
  That an Event Core the kernel refuses to load is refused, which is why tests/test_events_load.php exists.
  The category of three kinds of event. info typed as the severity. What is typed at great length. A summary that was cut.
  A quarantine record that was read & does not hold the bytes of its path. Which of two lines with one identifier is found.
  A reason longer than text is ever cut at, which had first been read as one of those that alter nothing.

The second run, with those checks, made 542 mutants. 494 were killed & 48 survived. The third killed 495, & the 47 left
are the ones in hrprotect-mutate-explained.txt, each beneath the reason it alters nothing.
The runner was then shown to fail. With one explanation taken out & one put in that explains nothing, it named both
& exited 1.

hrprotect-mutate.py --lines changes the Event Core & the lines of protectCore.php that keep or report an event. It changes
nothing else, so nothing in this section is about the kernel, the scan, the Quarantine pipeline or a scan in the background.


DELETE EVERY EARLIER TESTS FOLDER.

  HRProtect-v0.0.1-tests              From the first build & from the first drop in.
  HRProtect-v0.0.2-tests              From the second & the third drop in.

Each of them holds tests/test_quarantine.php, & line 97 of it, in all four archives, is

  exec('rm -rf '.escapeshellarg($other).'/*');

$other is the third thing typed after the name of the suite. Typed as its README says, the line empties the
folder that was named. With the third left out, $other is empty text, the command is  rm -rf ''/*  & the shell
makes  /*  of that. Run as root, it removes everything in the filesystem root that it can.

That is what removed the build workspace on 11/16/2026. The suite was started by hand with two things after its
name where it wanted three. PHP said so in a warning & went on. Nothing of HRProtect's did it, & nothing of the
Engine's. removeTreeWithoutFollowing() was not involved.

The same folders hold fresh() & freshFolder(), which run  rm -rf  on a path made from what was typed, & hrprotect-e2e.sh &
hrprotect-mutate.py, which run the suites. None of them is safe to start on a machine that matters. None of them is here.


HOW A SUITE IS KEPT FROM DOING THAT AGAIN.

The library & the two runners are the Engine's own from v0.0.9, in Documentation/Build/Tests, & Documentation/ABOUT_QUALITY_CONTROL.txt
describes them under --About The Engine's Tests--. They are the ones this folder held until then, & what they do is what they did.

  1. A suite runs only inside contained.sh, which runs it in bubblewrap. Everything the machine has mounted is
     bound read only. /mnt, /mnt/other & /tmp are new & in memory, & are gone when the suite ends. The suite has
     process numbers of its own & no network. contained.sh holds no rm, rmdir, unlink or mv.
  2. A suite does not take that on trust. The library asks the kernel, with is_writable() on every mount
     point it can see, whether anything that was there before could be written. Where it could, the suite stops
     before it has done anything. Started outside contained.sh, a suite stops there. Asking writes nothing.
  3. A suite stops at the first warning or notice PHP raises. A variable that was never set is a warning, so it
     never goes on to be used as a path.
  4. Every path a suite writes is handed to it by scratchPath() or otherPath(), which build it from plain names
     beneath the two scratch folders. What was typed after the name of a suite is the tree to test & nothing else.
  5. The library has no function that removes a file or a folder, & no suite here removes one. A suite makes new
     names & leaves them, & they are memory. Where a suite needs a name gone, or a folder begun again, setAside()
     moves what was there to another name on the same scratch filesystem.
  6. A function is not lifted out of the tree where it calls something that removes, renames or runs anything, unless
     the suite names that call as one it expects.
  7. test_hrprotect_scan-cli.php unmounts three tmpfs, each of which it mounted itself beneath the scratch folder. test_hrprotect_detach-cli.php
     makes the other scratch folder read only for one check & writable again. Neither reaches outside the container.

Keep the tree under test & this folder out of /mnt, /tmp, /sys & /run. A suite cannot see what those held.


THE ADOPTION SCRIPTS.

  bash Documentation/Build/Adoption/adopt.sh /path/to/the/Engine /path/to/HRProtect
  python3 -I -B Documentation/Build/Adoption/check_adoption.py /path/to/the/Engine /path/to/HRProtect

/path/to/the/Engine is the Engine as its maintainer distributes it, unpacked. It is read, & never changed.
adopt.sh writes ten documents of the tree from the Engine's own copies with HRProtect's additions put in, then the error catalogue.
It gives one document the mode 0644, & then runs check_adoption.py. Each of the first two steps writes text into the tree it is
handed, & none removes anything. Run against a tree that is already as it should be, it leaves every byte of it as it was.
check_adoption.py reads both trees & changes neither. It copies the tree into a temporary folder of its own, has the Engine's own
tool write each approval record & README again in the copy, & compares. Python removes that folder.
Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt says what each step does, under --Bringing This Application To A Later Engine--.

  engine_document_additions.txt   What HRProtect adds to ten documents of the Engine's, each with the place it goes.
  errors_header_lines.txt         The eleven lines added to the header of the error catalogue.
  errors_guards.txt               HRProtect's three guards.
  errors_block.txt                HRProtect's errors, its reservation & its five blocks of warnings.
  adopt_error_descriptions.py     Writes the catalogue. From v0.0.9 it puts the numbered entries where their numbers put them.


WHAT IS NOT CHECKED.

A change is made by rule to every function of protectCore.php that a unit suite lifts, which is every function of it but six.
The lines of protectCore.php that are in no function, which find the kernel, load it & hand the command line over, are changed
by nothing. hrprotect-e2e.sh runs them as a command line does.
From v0.0.9 no change is made by rule to any file of the Engine's. The Event Core, the Quarantine pipeline & the functions HRProtect
had added to the kernel & the Engine were changed by rule until then. They are the Engine's now, with the Engine's suites, & the
Engine carries no tool that changes its code. Its suites are proven by the faults its README lists as planted by hand.

What v0.0.9 adds to what nothing in this folder runs:

  A scanner the Engine stops at an hour. hrprotect-e2e.sh stops a scanner that never finishes, at three seconds. The scanner there is
  a file of the script's own that waits, & not ScanCore reading a file too large for it.
  An approval that lapses because the day came. hrprotect-e2e.sh changes the day in the installed records, & no test waits for one.
  The Engine's test_limits-cli.php, which cannot run from HRProtect's root. So nothing here runs a command of a scanner inside a
  systemd scope, & --Enable Per Conversion Limits-- is still FALSE as HRProtect is shipped.
  The Storage, Page, Encryption & Gate Cores, which HRProtect carries, pins nowhere & does not load. The Engine's suites of each
  pass from HRProtect's root, & no command of HRProtect's reaches one. The Authentication Core is pinned, & -v reports it,
  & no command of HRProtect's signs anybody in.
  An installation of v0.0.6 or earlier brought straight to v0.0.9. hrprotect-upgrade-to-v009.sh begins at v0.0.7 or at v0.0.8.
  The way back made any other way than the one hrprotect-upgrade-to-v009.sh makes it. Nothing here puts Last-Installed-Version in the
  place of Application.
  An upgrade, or the way back, with a timer of HRProtect's enabled. systemd is not running where the tests run.
  The error a pipeline raises where a signal ends the command that reads its scanner's version, made to happen. It was met once,
  by chance, & hrprotect-stop-as-systemd.sh counts it where it meets it.

What nothing in this folder ran at v0.0.8, which still stands but where a line above says otherwise:

  Two of the three events startDetachedScan() keeps where a scan in the background cannot be started, as a record that is
  switched on holds them. test_hrprotect_detach-cli.php runs all three with the record switched off & holds what each hands on,
  test_hrprotect_events-cli.php holds what is made of what is handed on, & hrprotect-e2e.sh runs the first of them through.
  The web side. The container has no network & no web server, so hrprotect-e2e.sh passes over it & says so.
  HRProtect started by systemd, or by anything but a command line. From v0.0.7 this is the largest thing nothing here runs.
  Anything of v0.0.7 under a systemd that is running. No unit HRProtect writes has been loaded, enabled or started by one,
  & nothing has been asked of a systemctl that had a manager to answer it. What systemctl is-enabled, is-active & show print is
  taken from systemd's documents, & test_hrprotect_schedule-cli.php answers with those words. Whether  systemctl daemon-reload  alone moves
  a timer that is running to a new calendar, & whether systemd then starts the command at once, is not known from here.
  The two units have been read by  systemd-analyze verify  only where test_hrprotect_schedule-cli.php says it could run it.
  Anything of v0.0.8 under a systemd that is running. The unit of the check is the first of HRProtect's that is confined, & no
  systemd has confined it. hrprotect-e2e.sh hides /home, /root & /run/user from the command, gives it a /tmp & a /var/tmp of its own
  & has it gain no privilege, by hand, in a mount namespace of the command's own. That is not systemd doing it. RestrictSUIDSGID
  is not done at all. The installation there is at /DATA/HRProtect, & one beneath /home is not made: hrprotect-e2e.sh hides /DATA the
  same way instead, & sees PHP leave with 1 for a file it cannot open.
  A check that systemd starts in the first moments of a boot or the last of a shutdown, when  systemctl is-active  may say of a
  timer that is about to run, or was just stopped, that it is not running. A part would be said to have stopped watching that had not.
  What  systemctl show  prints for when a timer next runs while the service of that timer is running. The row leaves the
  sentence out where systemd names no time, & test_hrprotect_check-cli.php holds that.
  A check ended while it writes. The kernel writes a file beside the one it replaces & renames it, so what is left is a record
  that is whole & perhaps a file with a random name in the Scans folder. Nothing here has made that happen.
  A check that is ended between keeping its events & writing down what it saw, but by having the write fail, which
  test_hrprotect_check-cli.php & test_hrprotect_detach-cli.php do. More than two checks at one moment. hrprotect-e2e.sh runs two, once.
  A scan on a schedule that systemd itself ends. hrprotect-stop-as-systemd.sh & hrprotect-e2e.sh send every process of a run TERM, which
  is what systemd sends, & see the run leave with status 3. How systemd then marks the unit is not known from here. Status 3 is
  not one the unit calls a success, so it is expected to be failed, &  systemctl reset-failed  or the next run that works clears it.
  The lines v0.0.7 added to the Engine's repairInstallation(), runEngineSetupCommand() & runCompleteInstall(), but through
  hrprotect-e2e.sh, where systemd is not running, so each takes the path that writes nothing.
  /dev as a machine has it. Inside the container it is a tmpfs, so no check here sees a scan refuse devtmpfs.
  --app-coverage where the Pipeline Core is not loaded, on a real installation. test_hrprotect_coverage-cli.php has it with stand-ins.
  A scan asked for by one process while --app-coverage --probe holds the lock in another. test_hrprotect_detach-cli.php holds the
  real lock from one process, & hrprotect-e2e.sh holds it from a shell while --app-coverage --probe is run.
  --probe against a scanner that takes long to start. ClamAV has one signature here, & loads at once.
  The two scanner pipelines, ScanCore & ClamAV, but through hrprotect-e2e.sh. No unit suite lifts a function of either.
  Six functions of protectCore.php that no unit suite lifts, which hrprotect-mutate.py names. hrprotect-e2e.sh runs each.
  The loop HRProtect added to the Engine's provisionAndMigrateDataRoot(), but through -fp in hrprotect-e2e.sh.
  A read that fails partway through a file. The check of a copy back that came out short stands in for the copy itself.
  A PHP that is set to remember no path it resolves. The suites pass on one & prove less: hrprotect-mutate.py would then
  report the change to readEventDay() that the new check kills as one that survived.
  Where unlink() goes. It was measured by hand, in the workspace this was built in, & goes where a name leads now.
