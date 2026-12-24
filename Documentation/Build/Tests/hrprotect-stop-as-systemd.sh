#!/bin/bash
# HRProtect v1.0.1 on the HRProprietary Engine v5.1.7. A run on a schedule that is stopped as systemd stops a service: every process of it is sent TERM at once.
# It is as v0.0.7 wrote it, but for two things. The runner it must be inside is the Engine's own from v0.0.9, which the tree carries,
# & it no longer holds that the log has no error at all, which its last lines say more of.
#
#   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained-install.sh bash Documentation/Build/Tests/hrprotect-stop-as-systemd.sh /path/to/HRProtect
#
# systemd is not running where this runs, & this is not systemd. It does what  systemctl stop hrprotect-scan.service  does to the
# processes of the service, which is to send each of them TERM, the scanner in its sandbox with them. Ctrl+C & --app-scan-stop reach
# the scan alone, & Documentation/Build/Tests/hrprotect-e2e.sh has those. It runs only inside that contained-install.sh, against an installation it makes itself
# in memory, & refuses to start anywhere else.
# It starts one run after another, each in a session of its own, & signals each a little later than the last, so that the signal
# finds a scan between two batches, in the middle of one & with its scanner just started. It does that with each scanner it finds.
# What is signalled is every process that descends from the run or is in a session one of them leads, & never where that would hold
# this script or the first process. After each it holds the run to what a unit would see & what an administrator would read.
# It makes 20000 small files & one large one in the memory it was given. It removes nothing.
# From v1.0.1 it stops, with status 4 & the reason, where the installation it has just made can build no sandbox, before it makes a check.
TREE=${1:-}
stop() { echo "STOPPED. $1" >&2; exit 4; }
[ "${HRP_CONTAINED:-}" = "1" ] && [ "${HRP_INSTALL:-}" = "1" ] || stop "This runs only inside the contained-install.sh the tree carries, in Documentation/Build/Tests."
[ -w / ] && stop "The filesystem root can be written here."
[ "$(stat -f -c %T /DATA 2>/dev/null)" = "tmpfs" ] || stop "/DATA is not memory made for this run."
case "$TREE" in /*) ;; *) stop "Name the tree to install from the filesystem root.";; esac
[ -f "$TREE/protectCore.php" ] || stop "$TREE holds no protectCore.php."
[ -e /DATA/HRProtect ] && stop "/DATA already holds an installation."
php -r 'exit(function_exists("pcntl_signal") && function_exists("pcntl_async_signals") ? 0 : 1);' || stop "This PHP has no pcntl, so a scan cannot be told of a signal."
DATA=/DATA/HRProtect; P=$DATA/Application/protectCore.php; CONF=$DATA/Application/Resources/config.php; W=/DATA/stop
PASS=0; FAIL=0; MISSED=0
ok()   { PASS=$((PASS+1)); }
bad()  { FAIL=$((FAIL+1)); echo "  FAIL  $1"; [ -n "${2:-}" ] && echo "$2" | tail -8 | cut -c1-300 | sed 's/^/        /'; }
yes()  { if eval "$2"; then ok; else bad "$1" "${3:-}"; fi; }
scanisrunning() { php $P --app-scan-status 2>&1 </dev/null | grep -Eq '^The scan [0-9]{8}-[0-9]{6}-[a-f0-9]{12} is running'; }
runprocesses() { ps -eo pid=,ppid=,sid= | awk -v top="$1" '{ pid[$1] = 1; parent[$1] = $2; session[$1] = $3 } END { held[top] = 1; do { grew = 0; for (p in pid) if (!(p in held) && ((parent[p] in held) || (session[p] in held))) { held[p] = 1; grew = 1 } } while (grew); for (p in held) print p }'; }
scannersgone() { for i in $(seq 1 240); do pgrep -x clamscan >/dev/null || pgrep -f '^php /res/ScanCore\.php' >/dev/null || break; sleep 0.25; done; }

OUT=$(cd "$TREE" && php protectCore.php -fp 2>&1 </dev/null); FPST=$?
# Before its first check it sees that the installation it made can build a sandbox, which every scan needs. The Engine proves that as -fp ends, & says so in its own row.
# From v1.0.1. Until then it went on, & on such a host its runs were over before the signal came.
if echo "$OUT" | grep -qF "Bubblewrap cannot build a namespace."; then echo "STOPPED. The installation this made cannot build a sandbox with bubblewrap in here, so it would run no scan, & every check that rests on one would fail & not say why. A host that restricts user namespaces does this, as Ubuntu 24.04 does through AppArmor as it is shipped: the Engine answers it with a copy of bubblewrap & a profile of its own, which cannot be installed where the root is read only. Run this where an account may build a user namespace. No check was made. See Documentation/Build/Tests/README_HRPROTECT.txt, WHAT A HOST MUST HAVE." >&2; exit 4; fi
[ "$FPST" = "0" ] || stop "-fp from $TREE failed."
SCANNERS="scancore"
if command -v clamscan >/dev/null 2>&1 && [ "$(stat -f -c %T /var/lib/clamav 2>/dev/null)" = "tmpfs" ]; then
  echo "ba80a158a3ee5510266c6741be829691:51:HRProtect.Test.Threat" > /var/lib/clamav/hrprotect-test.hdb; SCANNERS="scancore clamav"
else echo "  SKIPPED  every run with ClamAV, because it is not installed or its database folder is not memory"; fi
mkdir -p $W/after; echo a > $W/after/a.txt
php -r 'for ($i = 0; $i < 20000; $i++) { $d = $argv[1]."/".($i % 40); if (!is_dir($d)) mkdir($d, 0755, TRUE); file_put_contents($d."/f".$i.".txt", "file ".$i); }' $W/first
head -c 150000000 /dev/zero > $W/first/zeros.bin
sed -i "s|^\$ScheduledScanPaths = .*;|\$ScheduledScanPaths = '$W/first, $W/after';|" $CONF
SENTENCE="The scan on a schedule scanned 1 of 2 path(s) & ended with status 3. A scan of it was stopped, & the run ended there."

for SCANNER in $SCANNERS; do
  sed -i "s|^\$DefaultVirusScanner = .*;|\$DefaultVirusScanner = '$SCANNER';|" $CONF
  for DELAY in 0.0 0.1 0.2 0.3 0.5 0.7 1.0 1.4 2.0; do
    REPORTS=$(ls $DATA/Reports 2>/dev/null | wc -l)
    setsid php $P --app-scan-scheduled > $W/out.txt 2>&1 < /dev/null &
    RUN=$!
    # A run that has ended before a scan of it was ever running is not waited for.
    for i in $(seq 1 400); do scanisrunning && break; kill -0 $RUN 2>/dev/null || break; sleep 0.05; done
    sleep $DELAY
    PIDS=$(runprocesses $RUN | sort -n | tr '\n' ' ')
    WHO=$(for q in $PIDS; do ps -o comm= -p $q 2>/dev/null; done | sort | uniq -c | tr -s ' ' | tr '\n' ',')
    if ! scanisrunning; then MISSED=$((MISSED+1)); wait $RUN; echo "  MISSED  $SCANNER after $DELAY s: the scan was over before it could be signalled"; continue; fi
    if [ "$(ps -o sid= -p $RUN | tr -d ' ')" != "$RUN" ] || [ "$(ps -o sid= -p $$ | tr -d ' ')" = "$RUN" ]; then bad "the run leads a session of its own" "$PIDS"; kill -TERM $RUN; wait $RUN; continue; fi
    case " $PIDS " in *" 1 "*|*" $$ "*) bad "the processes of the run are its own" "$PIDS"; kill -TERM $RUN; wait $RUN; continue;; esac
    kill -TERM $PIDS 2>/dev/null
    wait $RUN; STATUS=$?
    SAID=$(cat $W/out.txt)
    yes "$SCANNER, TERM to$WHO after $DELAY s: the run leaves with status 3" "[ $STATUS = 3 ]" "status $STATUS"
    yes "$SCANNER after $DELAY s: the scan says which signal, & the run says a scan of it was stopped" "echo \"\$SAID\" | grep -qF 'The scan was sent the signal TERM & stopped.' && echo \"\$SAID\" | grep -qF '$SENTENCE'" "$SAID"
    yes "$SCANNER after $DELAY s: the scan wrote its report, & the path after it was not scanned" "[ \$(ls $DATA/Reports | wc -l) = $((REPORTS+1)) ] && ! (echo \"\$SAID\" | grep -qF 'Scanning $W/after with')" "$SAID"
    yes "$SCANNER after $DELAY s: the run was written down as stopped short" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); exit((is_array(\$r) && \$r[\"ExitStatus\"] === 3 && \$r[\"PathsAsked\"] === 2 && \$r[\"PathsScanned\"] === 1) ? 0 : 1);' $DATA/Scans/schedule.state"
    scannersgone
    yes "$SCANNER after $DELAY s: nothing a scan staged is left, no scan is running & no scanner is" "[ \"\$(ls $DATA/Scans | tr '\n' ' ')\" = 'scan.lock scan.state schedule.state ' ] && ! scanisrunning && ! pgrep -x clamscan >/dev/null && ! pgrep -f '^php /res/ScanCore' >/dev/null" "$(ls $DATA/Scans | tr '\n' ' ')"
  done
done
# A signal that reaches a scanner may leave an error in the log that is not HRProtect's, as Documentation/ABOUT_SCANNING.txt has said since v0.0.2.
# The ClamAV pipeline asks ClamAV for its version before each run. Where the signal ends that command the Engine cannot tell ClamAV from a
# scanner that is not there, & the pipeline says so as its error 502. Every check above holds such a run to what a stopped run is, so it is
# counted here & is no failure. Any other error is one. Until v0.0.9 this held that the log has no error at all, which no run that was
# made of it had met, & one of the first four of v0.0.9 did.
BLAMES='HRProtect-502, [0-9a-f/]+: ClamAV is missing, too old, or unusable, so nothing was scanned!$'
ERRORS=$(cat $DATA/Engine/HRProtect_Cli_* | grep -F 'ERROR!!!')
BLAMED=$(echo "$ERRORS" | grep -cE "$BLAMES")
OTHERS=$(echo "$ERRORS" | grep -F 'ERROR!!!' | grep -vE "$BLAMES")
yes "nothing in the log is an error, but the 502 of a pipeline that was asking its scanner for its version as the signal came" "[ -z \"\$OTHERS\" ]" "$(echo "$OTHERS" | head -3)"
sed -i "s|^\$ScheduledScanPaths = .*;|\$ScheduledScanPaths = '$W/after';|" $CONF
OUT=$(php $P --app-scan-scheduled 2>&1 </dev/null); STATUS=$?
yes "the next run is not stopped by a signal an earlier one was sent" "[ $STATUS = 0 ]" "$OUT"
echo "stopped as systemd stops a service: $PASS passed, $FAIL failed, $MISSED run(s) were over before the signal, & in $BLAMED the signal ended the command that reads ClamAV's version."
[ "$FAIL" = "0" ] && [ "$PASS" -gt 5 ]
