#!/bin/bash
# HRProtect v1.0.1 on the HRProprietary Engine v5.1.7. The upgrade an administrator makes to v1.0.1 from v1.0.0, & the way back.
#
#   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained-install.sh bash Documentation/Build/Tests/hrprotect-upgrade.sh /path/to/v1.0.0 /path/to/HRProtect
#
# It runs only inside the contained-install.sh the tree of v1.0.1 carries, in Documentation/Build/Tests, against an installation it makes
# itself in memory, & refuses to start anywhere else. Each tree is a whole release, where this can read it & cannot write it.
# The first is v1.0.0, as the release was handed over or as the public repository holds it.
# v1.0.1 changes no command of HRProtect's & adds no setting. It takes the Engine's v5.1.7, which holds one file of code more, its App
# Core. So this holds four things: that what v1.0.0 kept is still read, that a config.php of v1.0.0 is used as it is, with no repair,
# that the Engine an installation runs is the later one, & that the way back is the one README.md gives, by hand.
#
# 1. It installs v1.0.0 with -fp, changes two settings, runs the scan on a schedule once, checks coverage once & keeps what was kept.
#    It sees the old behaviour there: the Engine v5.1.5ur, with no App Core.
# 2. It installs v1.0.1 over it with -fp from its tree, & sees what an administrator would: which config.php is in use, where the one
#    before it is kept, the Engine it runs, & that what was quarantined, recorded, reported & written down is still there & is read.
# 3. It makes the first check of coverage on a schedule after the upgrade, which compares with the check v1.0.0 made.
# 4. It puts the config.php of v1.0.0 back, & sees v1.0.1 use it as it is: nothing is refused, & --config --repair writes nothing.
# 5. It has v1.0.1 put back what v1.0.0 quarantined, & a scan on the schedule find it again.
# 6. It runs -fp from the tree of v1.0.0, as somebody going back would, & sees it refused with nothing changed, because v1.0.1 holds the
#    App Core & v1.0.0 does not. Then it goes back by hand with the two commands README.md gives, which it reads there first. It sees
#    v1.0.0 read what v1.0.1 left, & v1.0.1 whole where it was moved to.
# 7. It installs v1.0.1 once more, & sees its next check compare with the last one made.
# 8. It goes back once more & unpacks v1.0.1 over the installation, config.php left out, as a release is unpacked over an installation
#    by hand. It sees every command run at once on the config.php of v1.0.0, --config --repair write nothing, & -fp take nothing away.
#
# It removes nothing itself. A file leaves quarantine through --app-restore, & a folder is moved to another name. The Engine's -fp removes
# the installation kept before the one it keeps, as it always does.
# systemd is not running in here. No unit is written by anything this runs, so what an enabled timer does through an upgrade is not seen.
# Nothing here reaches a network, so -u is not run.
# It is written for these two releases, & stops where it is handed any other.
# It stops as well, with status 4 & the reason, where the first installation it makes can build no sandbox, before it makes a check.
OLD=${1:-}; NEW=${2:-}
stop() { echo "STOPPED. $1 Nothing was run. See Documentation/Build/Tests/README_HRPROTECT.txt." >&2; exit 4; }
[ "${HRP_CONTAINED:-}" = "1" ] && [ "${HRP_INSTALL:-}" = "1" ] || stop "This script runs only inside the contained-install.sh the tree carries, in Documentation/Build/Tests."
[ "$(id -u)" = "0" ] || stop "It is not running as root."
[ -w / ] && stop "The filesystem root can be written here."
[ "$(stat -f -c %T /DATA 2>/dev/null)" = "tmpfs" ] || stop "/DATA is not memory made for this run."
[ "$(stat -f -c %T /tmp 2>/dev/null)" = "tmpfs" ] || stop "/tmp is not memory made for this run."
case "$OLD" in /*) ;; *) stop "Name the tree of v1.0.0 from the filesystem root.";; esac
case "$NEW" in /*) ;; *) stop "Name the tree of v1.0.1 from the filesystem root.";; esac
[ -f "$OLD/protectCore.php" ] && [ -f "$NEW/protectCore.php" ] || stop "Name the tree of v1.0.0 & then the tree of v1.0.1."
[ -w "$OLD/protectCore.php" ] && stop "$OLD can be written here."
[ -w "$NEW/protectCore.php" ] && stop "$NEW can be written here."
[ -e /DATA/HRProtect ] && stop "/DATA already holds an installation."
versionOf() { sed -n "s/^ *[$]HRProtectVersion = 'v\([0-9.]*\)';.*$/\1/p" "$1/protectCore.php" | head -1; }
OLDV=$(versionOf "$OLD"); NEWV=$(versionOf "$NEW")
[ "$OLDV" = "1.0.0" ] || stop "$OLD is not the tree of v1.0.0."
[ "$NEWV" = "1.0.1" ] || stop "$NEW is not the tree of v1.0.1."
DATA=/DATA/HRProtect; A=$DATA/Application; P=$A/protectCore.php; CONF=$A/Resources/config.php; KEPT=$DATA/Last-Installed-Version
W=/DATA/upgrade; ASIDE=/DATA/aside; APPCORE=Resources/Engine/Cores/appCore.php; ENGINE=Resources/Engine/engine.php
MOVED=/DATA/HRProtect-Application-v$NEWV
STATE=$DATA/Scans/coverage.state; RAN=$DATA/Scans/schedule.state
PASS=0; FAIL=0
ok()   { PASS=$((PASS+1)); }
bad()  { FAIL=$((FAIL+1)); echo "  FAIL  $1"; [ -n "${2:-}" ] && echo "$2" | head -14 | cut -c1-400 | sed 's/^/        /'; }
run()  { OUT=$(php $P "$@" 2>&1 </dev/null); ST=$?; }
install() { OUT=$(cd "$1" && php protectCore.php -fp 2>&1 </dev/null); ST=$?; }
is()   { [ "$ST" = "$2" ] && ok || bad "$1: status $ST, expected $2" "$OUT"; }
has()  { echo "$OUT" | grep -qF -- "$2" && ok || bad "$1: output lacks [$2]" "$OUT"; }
lacks(){ echo "$OUT" | grep -qF -- "$2" && bad "$1: output holds [$2]" "$OUT" || ok; }
yes()  { if eval "$2" >/dev/null 2>&1; then ok; else bad "$1"; fi; }
eicar() { php -r '$e = "X5O!P%@AP[4\\PZX54(P^)7CC)7}\$"."EICAR-STANDARD-ANTIVIRUS-TEST-FILE!\$H+H*"; file_put_contents($argv[1], $e);' "$1"; }
evcount() { cat $DATA/Events/Events-*.jsonl 2>/dev/null | wc -l; }
quarantined() { ls $DATA/Quarantine | grep quarantined | sed 's/.quarantined//'; }
row() { printf '    %-15s %-9s %-9s %-9s %s' "$1" "$2" "$3" "$4" "$5"; }
NOSYSTEMDCHECK="systemd is not running on this server, so nothing HRProtect writes looks at these parts on a schedule.  sudo php protectCore.php --app-coverage-scheduled  looks once."
FIRSTCHECK="This check has no earlier one to compare with, so it says nothing of what changed."
NOCHANGE="No part has stopped watching, & none has begun to, since the last check, on"
NOTHINGMISSING="Every setting is present. Nothing was written."
# The two commands README.md gives for the way back, word for word.
BACK1="sudo mv /DATA/HRProtect/Application /DATA/HRProtect-Application-v$NEWV"
BACK2="cd /path/to/HRProtect-v$OLDV && sudo php protectCore.php -fp"

echo "== 1. v$OLDV is installed, given two settings of its own & used."
install "$OLD"
# Before its first check it sees that the installation it made can build a sandbox, which every scan needs. The Engine proves that as -fp ends, & says so in its own row.
if echo "$OUT" | grep -qF "Bubblewrap cannot build a namespace."; then echo "STOPPED. The installation this made cannot build a sandbox with bubblewrap in here, so it would run no scan, & every check that rests on one would fail & not say why. A host that restricts user namespaces does this, as Ubuntu 24.04 does through AppArmor as it is shipped: the Engine answers it with a copy of bubblewrap & a profile of its own, which cannot be installed where the root is read only. Run this where an account may build a user namespace. No check was made. See Documentation/Build/Tests/README_HRPROTECT.txt, WHAT A HOST MUST HAVE." >&2; exit 4; fi
is "-fp from the tree of v$OLDV" 0; has "it is installed" "into $A."
run -v; has "v$OLDV reports its version" "HRProtect $OLDV"; lacks "nothing fails its checks" "check(s) failed"
has "v$OLDV runs the Engine v5.1.5ur" "  Engine     5.1.5ur, requires 5.1.5ur"; has "& its Environment Core v5.1.2r" "& its Environment Core 5.1.2r, requires 5.1.2r"
yes "the installation of v$OLDV holds no App Core, & neither does its tree" "[ ! -e $A/$APPCORE ] && [ ! -e '$OLD/$APPCORE' ]"
yes "its config.php is a config.php of v$OLDV" "grep -q \"^\\\$ConfigVersion = 'v$OLDV';\" $CONF"
mkdir -p $W/files; echo clean > $W/files/a.txt; eicar $W/files/eicar.com; chmod 0640 $W/files/eicar.com; WHOSE=$(stat -c '%U %a' $W/files/eicar.com)
sed -i 's|^\$ScanBatchFiles = .*;|$ScanBatchFiles = 250;|' $CONF
sed -i "s|^\$ScheduledScanPaths = .*;|\$ScheduledScanPaths = '$W/files';|" $CONF
yes "two settings were changed in its config.php" "grep -q '^\$ScanBatchFiles = 250;' $CONF && grep -q \"^\\\$ScheduledScanPaths = '$W/files';\" $CONF"
run --app-scan-scheduled; is "v$OLDV runs its schedule, & finds a threat" 1; has "v$OLDV quarantines it" "quarantined as"; has "v$OLDV says how the run went" "The scan on a schedule scanned 1 of 1 path(s) & ended with status 1."
ID=$(quarantined | head -1)
yes "one file is in quarantine, & it is gone from where it was" "[ -n '$ID' ] && [ ! -e $W/files/eicar.com ]"
REPORT=$(ls $DATA/Reports/Scan-*.json 2>/dev/null | head -1)
yes "the run left a report" "[ -f '$REPORT' ]"
cp "$REPORT" $W/report-as-it-was.json
run --app-coverage-scheduled; is "v$OLDV checks coverage, which is not whole where a schedule was asked for & systemd is not running" 1
has "it is the first check" "  $FIRSTCHECK No check on a schedule has written down what it saw."
yes "v$OLDV wrote down what it saw" "[ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ]"
cp $STATE $W/state-as-it-was
EVENTS=$(evcount)
yes "v$OLDV kept events, & wrote down how its run went" "[ $EVENTS -gt 0 ] && [ \"\$(stat -c '%U %a' $RAN)\" = 'root 600' ]"
cp $RAN $W/ran-as-it-was
run -v; has "-v of v$OLDV counts the schedule as a check that failed, where a path is set & systemd is not running" "1 check(s) failed"

echo "== 2. v$NEWV is installed over it, from a tree unpacked beside it."
install "$NEW"; is "-fp from the tree of v$NEWV, over v$OLDV" 0
has "it says where the installation it replaced is kept" "The installation it replaced is kept at $KEPT."
lacks "nothing was left undone" "NOT DONE"; lacks "nothing was refused" "REFUSED"; lacks "nothing failed" "FAILED"; lacks "nothing was taken away, because v$NEWV retires nothing" "REMOVED"
echo "$OUT" | grep "^  Installed " | cut -c1-200
run -v; has "v$NEWV reports its version" "HRProtect $NEWV"; lacks "nothing fails its checks" "check(s) failed"
has "v$NEWV runs the Engine v5.1.7r" "  Engine     5.1.7r, requires 5.1.7r"; has "& its Environment Core v5.1.7r" "& its Environment Core 5.1.7r, requires 5.1.7r"
lacks "no warning comes with it" "WARNING!!!"; lacks "& no error" "ERROR!!!"
yes "the installation holds the Engine's App Core, which v$OLDV did not ship, & what is kept holds none" "cmp -s $A/$APPCORE '$NEW/$APPCORE' && [ ! -e $KEPT/$APPCORE ]"
yes "what is kept is v$OLDV whole" "cmp -s $KEPT/protectCore.php '$OLD/protectCore.php' && cmp -s $KEPT/$ENGINE '$OLD/$ENGINE'"
yes "the config.php in use is the one v$NEWV carries, to the byte" "cmp -s $CONF '$NEW/Resources/config.php'"
yes "it names no path, & is a config.php of v$OLDV still, because v$NEWV adds no setting" "grep -q \"^\\\$ScheduledScanPaths = '';\" $CONF && grep -q \"^\\\$ConfigVersion = 'v$OLDV';\" $CONF"
yes "the config.php v$NEWV carries sets what the one v$OLDV carries sets, line for line, & differs in its comments alone" "[ -n \"\$(grep '^[$]' '$OLD/Resources/config.php')\" ] && [ \"\$(grep '^[$]' '$NEW/Resources/config.php')\" = \"\$(grep '^[$]' '$OLD/Resources/config.php')\" ] && ! cmp -s '$NEW/Resources/config.php' '$OLD/Resources/config.php'"
yes "the config.php of v$OLDV is kept, with its two settings" "grep -q '^\$ScanBatchFiles = 250;' $KEPT/Resources/config.php && grep -q \"^\\\$ScheduledScanPaths = '$W/files';\" $KEPT/Resources/config.php"
run --app-coverage; is "coverage is whole, because the config.php v$NEWV carries names no path" 0
has "it is v$NEWV that says so" "What is watching, as HRProtect $NEWV stands on this server."
has "ScanCore is ready, at the version its pipeline declares" "$(row ScanCore scanner ready 5.0.1 'It is the default scanner.')"
has "the quarantine is ready, at the version its pipeline declares" "$(row Quarantine file ready 4.3.1 'A file a scan finds infected is quarantined.')"
has "the Event Core is the Engine's, & is ready" "$(row 'Event Core' core ready 4.3.1r 'What is done & found is recorded.')"
has "the schedule is off, & its row still says how the run of v$OLDV went" "$(row 'Scheduled scan' timer off - 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled. It last ran ')"; has "which is what v$OLDV wrote down" ", scanned 1 of 1 path(s) & ended with status 1."
has "& so is the check on a schedule" "$(row 'Scheduled check' timer off - "$NOSYSTEMDCHECK")"
run --app-quarantine; is "the quarantine is listed" 0; has "what v$OLDV quarantined is still there" "$ID"
run --app-quarantine $ID; is "v$NEWV shows what is known of it" 0; has "it knows where the file was" "$W/files/eicar.com"
run --app-events; is "the events are listed" 0; has "the events v$OLDV kept are still read" "file.infected"; has "the event of its run with them" "schedule.finished"
yes "no event was lost, & none was kept by installing" "[ \$(evcount) = $EVENTS ]"
yes "what v$OLDV wrote down of its run & of its check is as it was, & so is its report" "cmp -s $RAN $W/ran-as-it-was && cmp -s $STATE $W/state-as-it-was && cmp -s '$REPORT' $W/report-as-it-was.json"

echo "== 3. The first check of coverage on a schedule after the upgrade."
MARK=$(evcount)
run --app-coverage-scheduled; is "the first check v$NEWV makes" 0
has "it compares with the check v$OLDV made" "  $NOCHANGE "; lacks "it is no first check" "$FIRSTCHECK"
yes "it keeps no event, because the schedule was unable then & is off now, & neither is ready" "[ \$(evcount) = $MARK ]"
yes "what it saw is written down, in a file that is root's & 0600, beside what v$OLDV wrote down of its run" "[ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ] && cmp -s $RAN $W/ran-as-it-was"
run --app-coverage-scheduled; is "the check after it" 0; has "the check after it finds nothing changed" "  $NOCHANGE "
run --setup --install-service; is "v$NEWV exits 0 from --setup --install-service" 0
has "it names the schedule of the scan" "Nothing here runs  protectCore.php --app-scan-scheduled  on a schedule."; has "& the schedule of the check" "Nothing here runs  protectCore.php --app-coverage-scheduled  on a schedule."
yes "no unit of HRProtect's was written to this machine" "! ls /etc/systemd/system/hrprotect-* >/dev/null 2>&1"

echo "== 4. The config.php of v$OLDV is put back, & used as it is."
cp $KEPT/Resources/config.php $CONF
MARK=$(evcount)
run --app-coverage-scheduled; is "a check with the config.php of v$OLDV, whose path is in use again with no systemd to run it" 1
lacks "it is not refused" "HRProtect-28000"; lacks "nothing is called missing" "is missing"
has "it looks at the parts" "What is watching, as HRProtect $NEWV stands on this server."
has "it says nothing stopped watching, because the schedule was off at the last check & is unable now" "  $NOCHANGE "; has "it says coverage is not whole" "Coverage is not whole. Scheduled scan is unable."
yes "& keeps no event of it" "[ \$(evcount) = $MARK ]"
OUT=$(echo YES | php $P --config --repair 2>&1); ST=$?; is "--config --repair on the config.php of v$OLDV" 0
has "it names the version the config.php reports" "Reports   v$OLDV"; has "& the one the core needs, which is the same" "Core needs v$OLDV"
has "it finds nothing to add" "$NOTHINGMISSING"; lacks "& offers to add nothing" "This will ADD"
yes "the config.php is the one v$OLDV had, to the byte, & no backup was written beside it" "cmp -s $CONF $KEPT/Resources/config.php && ! ls $CONF.hrprotect-*.bak"
yes "the config.php is root's & 0644" "[ \"\$(stat -c '%U %a' $CONF)\" = 'root 644' ]"
run --app-coverage; is "with the path of v$OLDV in use again & no systemd, the schedule is not watching" 1
has "its row says how the last run went, which v$OLDV wrote down" "runs it by hand. It last ran "; has "& what that run did" ", scanned 1 of 1 path(s) & ended with status 1."
run -v; has "-v counts its row as a check that failed" "1 check(s) failed"; has "& it is v$NEWV that counts it" "HRProtect $NEWV"

echo "== 5. What v$OLDV quarantined is put back by v$NEWV, & a scan on the schedule finds it again."
run --app-restore $ID; is "v$NEWV restores what v$OLDV quarantined" 0; has "it says where" "Put back at $W/files/eicar.com"
yes "the file is back, with the owner & the mode it had before v$OLDV quarantined it, & the quarantine has let go of it" "[ '$WHOSE' = 'root 640' ] && [ \"\$(stat -c '%U %a' $W/files/eicar.com)\" = '$WHOSE' ] && [ -z \"\$(quarantined)\" ]"
run --app-scan-scheduled; is "a run on the schedule finds it" 1; has "it is quarantined again" "quarantined as"; has "the run says how it went" "The scan on a schedule scanned 1 of 1 path(s) & ended with status 1."
ID2=$(quarantined | grep -vF "$ID" | head -1)
yes "it is in quarantine under another name, & gone from where it was" "[ -n '$ID2' ] && [ ! -e $W/files/eicar.com ]"
yes "what the check wrote down is still there after a scan, which removes what an earlier scan left" "[ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ]"

echo "== 6. The way back. -fp from the tree of v$OLDV is refused, & the two commands README.md gives go back by hand."
EVENTS=$(evcount); cp $STATE $W/state-of-new; cp $CONF $W/config-of-new
install "$OLD"; is "-fp from the tree of v$OLDV, over v$NEWV" 1; has "it says it was not done" "NOT DONE"
has "it says why, & names the file" "The tree at $OLD lacks 1 file(s) of code the installation at $A holds, $APPCORE among them, so it was not installed."
run -v; has "the installation is v$NEWV still" "HRProtect $NEWV"; has "on the Engine v5.1.7r" "  Engine     5.1.7r, requires 5.1.7r"
yes "nothing was changed: the code, the config.php & what is kept are as they were" "cmp -s $P '$NEW/protectCore.php' && cmp -s $A/$APPCORE '$NEW/$APPCORE' && cmp -s $CONF $W/config-of-new && cmp -s $KEPT/protectCore.php '$OLD/protectCore.php' && grep -q '^\$ScanBatchFiles = 250;' $KEPT/Resources/config.php"
yes "no event was kept or lost, & what is quarantined is still there" "[ \$(evcount) = $EVENTS ] && [ \"\$(quarantined)\" = '$ID2' ]"
yes "README.md of v$NEWV gives the two commands that go back, which are the two run here" "grep -qF '$BACK1' '$NEW/README.md' && grep -qF '$BACK2' '$NEW/README.md'"
mv $A $MOVED; MOVEDST=$?
yes "the first moves the installation out of the data location, & removes nothing" "[ '$MOVEDST' = '0' ] && [ ! -e $A ] && cmp -s $MOVED/protectCore.php '$NEW/protectCore.php' && cmp -s $MOVED/Resources/config.php $W/config-of-new"
install "$OLD"; is "the second, -fp from the tree of v$OLDV, with no installation in the way" 0; lacks "nothing was left undone" "NOT DONE"
run -v; has "v$OLDV reports its version" "HRProtect $OLDV"; lacks "nothing fails its checks" "check(s) failed"; has "it runs the Engine v5.1.5ur again" "  Engine     5.1.5ur, requires 5.1.5ur"
yes "the installation holds no App Core" "[ ! -e $A/$APPCORE ]"
yes "the config.php in use is the one v$OLDV carries" "cmp -s $CONF '$OLD/Resources/config.php'"
yes "v$NEWV is whole where it was moved to, with the config.php it used. Its tree holds one folder more, .github, which -fp installs nowhere" "[ -z \"\$(diff -rq '$NEW' $MOVED 2>&1 | grep -v -xF 'Files $NEW/Resources/config.php and $MOVED/Resources/config.php differ' | grep -v -xF 'Only in $NEW: .github')\" ] && cmp -s $MOVED/Resources/config.php $W/config-of-new"
run --app-coverage; is "v$OLDV says coverage is whole, with the config.php it carries" 0
run --app-events; is "v$OLDV lists the events" 0; has "it reads the event of what v$NEWV quarantined" "$ID2"; lacks "it calls none of them no event" "are not events"
yes "no event was lost" "[ \$(evcount) = $EVENTS ]"
run --app-quarantine; is "v$OLDV lists the quarantine" 0; has "what v$NEWV quarantined is in it" "$ID2"
yes "what the check of v$NEWV wrote down is left where it is, as it was" "cmp -s $STATE $W/state-of-new && [ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ]"
run --app-restore $ID2; is "v$OLDV restores what v$NEWV quarantined" 0; has "it says where" "Put back at $W/files/eicar.com"
run --app-scan $W/files; is "a scan by v$OLDV finds it again" 1; has "& quarantines it" "quarantined as"
MARK=$(evcount)
run --app-coverage-scheduled; is "a check by v$OLDV compares with the check v$NEWV made" 0; has "& says the schedule, which was unable then & is off now, has not stopped watching" "  $NOCHANGE "
yes "& keeps no event" "[ \$(evcount) = $MARK ]"

echo "== 7. v$NEWV is installed once more, & its next check compares with the last one made."
install "$NEW"; is "-fp from the tree of v$NEWV, over v$OLDV, a second time" 0; has "it keeps what it replaced" "The installation it replaced is kept at $KEPT."
run -v; has "v$NEWV reports its version" "HRProtect $NEWV"; lacks "nothing fails its checks" "check(s) failed"
MARK=$(evcount)
run --app-coverage-scheduled; is "the first check after coming back" 0; lacks "it is no first check" "$FIRSTCHECK"
has "it says nothing stopped watching" "  $NOCHANGE "; has "coverage is whole, because the config.php v$NEWV carries names no path" "Every part that is switched on is ready."
yes "& keeps no event" "[ \$(evcount) = $MARK ]"

echo "== 8. The other way in. v$NEWV is unpacked over an installation of v$OLDV, config.php left out, & runs on the config.php it finds."
mkdir $ASIDE; mv $A $ASIDE/Application-of-v$NEWV
install "$OLD"; is "v$OLDV is installed by hand once more" 0
sed -i 's|^\$ScanBatchFiles = .*;|$ScanBatchFiles = 250;|' $CONF
cp $CONF $W/config-in-place
tar -C "$NEW" --exclude='./Resources/config.php' -cf - . | tar --touch -xf - -C $A; UNPACKED="${PIPESTATUS[0]} ${PIPESTATUS[1]}"
yes "the whole release is unpacked over it, but for config.php" "[ '$UNPACKED' = '0 0' ] && cmp -s $P '$NEW/protectCore.php' && cmp -s $A/$APPCORE '$NEW/$APPCORE' && cmp -s $CONF $W/config-in-place"
run -v; is "v$NEWV runs on the config.php of v$OLDV at once" 0; has "it reports its version" "HRProtect $NEWV"; lacks "& refuses nothing" "HRProtect-28000"; lacks "nothing fails its checks" "check(s) failed"
has "it runs the Engine v5.1.7r" "  Engine     5.1.7r, requires 5.1.7r"
eicar $W/files/eicar-again.com
run --app-scan $W/files; is "a scan runs, & finds a threat" 1; has "which it quarantines" "quarantined as"; has "it reads the files" "Files read"
OUT=$(php $P --config --repair 2>&1 </dev/null); ST=$?; is "--config --repair with nothing typed exits 0, because it has nothing to ask" 0; has "it says so" "$NOTHINGMISSING"
yes "the config.php is as it was" "cmp -s $CONF $W/config-in-place"
OUT=$(php $P -fp 2>&1 </dev/null); ST=$?; is "-fp, run in the installation" 0
lacks "it takes nothing away, because v$NEWV retires nothing v$OLDV shipped" "REMOVED"; lacks "nothing was left undone" "NOT DONE"
DIFFERS=$(diff -rq "$NEW" $A 2>&1 | grep -v -xF "Files $NEW/Resources/config.php and $A/Resources/config.php differ")
yes "the installation differs from the tree of v$NEWV by its config.php alone" "[ -z \"\$DIFFERS\" ] && cmp -s $CONF $W/config-in-place"
run -v; has "v$NEWV reports its version" "HRProtect $NEWV"; lacks "nothing fails its checks" "check(s) failed"
yes "the setting v$OLDV was given is still in use" "grep -q '^\$ScanBatchFiles = 250;' $CONF && grep -q \"^\\\$ConfigVersion = 'v$OLDV';\" $CONF"
run --app-coverage; is "coverage is whole" 0; has "ScanCore is ready" "$(row ScanCore scanner ready 5.0.1 'It is the default scanner.')"; has "& so is the Event Core" "$(row 'Event Core' core ready 4.3.1r 'What is done & found is recorded.')"
eicar $W/files/eicar-once-more.com
run --app-scan $W/files; is "a scan after -fp finds a threat" 1; has "& quarantines it" "quarantined as"
echo
echo "upgrade to v$NEWV from v$OLDV: $PASS as expected, $FAIL not."
[ "$FAIL" = "0" ]
