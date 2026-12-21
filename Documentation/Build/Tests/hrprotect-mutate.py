#!/usr/bin/env python3
# / HRProtect v1.0.0 on the HRProprietary Engine v5.1.5. Proves that the unit suites fail when the code they test is wrong.
# /
# /   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained-install.sh python3 -I -B Documentation/Build/Tests/hrprotect-mutate.py /path/to/HRProtect [--lines] [--guards] [--function NAME] [--list]
# /
# / It makes mutants of two kinds, & with neither word after it makes both.
# /   --lines   One small change to a line, made by rule, of every function of protectCore.php that a suite lifts, on every line.
# /             The suites that lift a function are run against each change to it. What survives is explained or is a missing check.
# /   --function NAME changes one function, & nothing else.
# /   --guards  One guard broken by hand, of the scan in protectCore.php. They are the mutants of Documentation/Build/Tests/hrprotect-mutate-guards.json.
# /             The suites of the scan are run against each, & every one must be killed.
# /
# / A check that has never failed has proven nothing. This makes one small wrong change to the code at a time, a mutant,
# / & runs the suites against it. A mutant a suite fails on is killed. One every suite passes on has survived, & is listed
# / at the end with the line it changed, so that a check can be written for it or it can be read as a change that alters nothing.
# /
# / A change that alters nothing a suite could see is written into Documentation/Build/Tests/hrprotect-mutate-explained.txt with the reason, & is then reported
# / as explained. The exit status is 0 only where every survivor is explained & every explanation still explains a survivor,
# / so that file cannot fall behind the code. An explanation is held to that by a run that made its mutant, or that changes every line of
# / its function: a run of one function does not judge the reasons of another.
# / A survivor that is not explained is printed in the form that file holds it in.
# /
# / It runs only inside the contained-install.sh the tree carries, which is the Engine's own from v0.0.9, & stops where it is anywhere else,
# / before it has done anything. There /DATA is memory. This copies the tree into it twice over, changes one file of a copy at a time, & puts
# / the file back as it was by writing it again. It removes nothing & renames nothing. What was typed after its name is the tree,
# / which is only read. Each suite is run inside the contained.sh that tree carries, within the container this is already in.
# /
# / WHAT IS CHANGED, FROM v0.0.9: protectCore.php, & nothing else.
# / Every function of it that a suite lifts is changed on every line, & run against the suites that lift it, which are read from each suite's
# / own calls of liftFunctions() & of liftFunctionsInto(). So a suite that comes to lift a function is run without being named here, & the two
# / functions v0.0.9 added, pipelineShortfall() & scannerShortfall(), were changed on every line the first time this was run.
# / Three lists below name lines of functions a suite does not hold whole: the lines of the scan, the quarantine & the version report that
# / keep or report an event, the lines that count what was judged by fewer scanners or name a scanner that was set aside, & the lines that
# / keep, ask for or lay out which parts are watching. Each such line is run against the suites its list names as well.
# /
# / WHAT IS NO LONGER CHANGED HERE, & WHY.
# / Until v0.0.9 this also changed every function of the Event Core & of the Quarantine pipeline, the functions HRProtect had added to the
# / kernel, the Engine, the Workflow Core & the Setup Core, & it broke 66 guards of those by hand. Each of those is the Engine's own from its
# / v4.3.1, where it was HRProtect's until then, & so is the suite that held it: Documentation/Build/Tests/test_events-cli.php, Documentation/Build/Tests/test_events_load-cli.php,
# / Documentation/Build/Tests/test_kernel-cli.php, Documentation/Build/Tests/test_quarantine-cli.php & the first eight sections of Documentation/Build/Tests/test_hrprotect_schedule-cli.php are the Engine's
# / test_events-cli.php, test_events_load-cli.php, test_kernel-cli.php, test_quarantine-cli.php & test_schedule-cli.php, in Documentation/Build/Tests.
# / HRProtect runs those from its own root, & does not change the Engine's code to prove them. The Engine carries no tool that changes its code
# / by rule. Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt says so to its maintainer, because a suite nothing has changed the code beneath
# / is a thinner proof than it was while this did.
# /
# / What a change is: a comparison turned round, && for or, TRUE for FALSE, a number raised by one, a negation taken out,
# / a continue or a break taken out, a warning made an ordinary log entry, an event not kept, one severity or state for another,
# / one verdict, one state of a scan or one action for another, & one reach of a timer for the other, confined for host & host for confined.
# / A function one of the lists below names, which protectCore.php does not hold, stops the run before a mutant is made.
# / A mutant PHP will not parse is not counted. A mutant that makes PHP raise a warning or an error is killed, because a suite
# / stops at the first one. A suite that takes longer than two minutes is killed with its mutant, & so is one that asks PHP for more
# / than SUITE_MEMORY. From v1.0.0 each suite is run with that limit, & each of the six passes with an eighth of it. Until then a mutant
# / that made a suite grow without bound took the memory of the whole machine before its two minutes were up.
# /
# / What is not changed by rule: the six functions of protectCore.php that NOT_LIFTED names, which no suite lifts. The end to end tests run each.
import json
import os
import queue
import re
import subprocess
import sys
import threading
import time

HERE = os.path.dirname(os.path.abspath(__file__))
# / The contained runner of the tree that was named, which main() sets once it has looked at the tree.
RUNNER = ''
# / The most memory PHP gives a suite. Each of the six passes with 64M, so a run that asks for more than this is a mutant's doing.
SUITE_MEMORY = '512M'
WORK = '/DATA/mutants'
EXPLAINED = os.path.join(HERE, 'hrprotect-mutate-explained.txt')
SUITES = ['test_hrprotect_events-cli.php', 'test_hrprotect_coverage-cli.php', 'test_hrprotect_schedule-cli.php', 'test_hrprotect_check-cli.php']
GUARDS = os.path.join(HERE, 'hrprotect-mutate-guards.json')
GUARD_SUITES = ['test_hrprotect_scan-cli.php', 'test_hrprotect_detach-cli.php']
# / The three functions that ask the Event Core where it stands, load it & hand it an event are the Engine's from v0.0.9, & are not here.
ENTRY_FUNCTIONS = ['eventPathFields', 'noteScanFailure', 'runEventsCommand', 'runEventCommand']
ENTRY_LINES = re.compile(r'noteEvent\(|noteScanFailure\(|\$eventSeverity|\$findingSentence|\$eventCoreState|\$eventCoreVersion|\$eventCoreNotice|eventCoreStanding\(')
ENTRY_HOSTS = ['applicationVersionReport', 'recordScanFinding', 'performScan', 'runRestoreCommand', 'runPurgeCommand']
SCAN_FUNCTIONS = ['probeScanner', 'noteScannerHealth', 'scanExitStatus']
SCAN_LINES = re.compile(r"ScanScannersSetAside|ScanScannerHealth|noteScannerHealth\(|\$healthWasNoted|'Partial'|scanExitStatus\(|\$fewerSentence")
SCAN_HOSTS = ['resetScanRecord', 'judgeStagedSet', 'performScan', 'writeScanReport', 'printScanSummary', 'runScanStatusCommand']
SCAN_SUITES = ['test_hrprotect_scan-cli.php', 'test_hrprotect_detach-cli.php', 'test_hrprotect_events-cli.php']
COVERAGE_FUNCTIONS = ['unkeptPipelineStanding', 'keptPipelineStanding', 'pipelineCoverageRow', 'eventCoreCoverageRow', 'loadCoverageRows', 'probeCoverageRows', 'coverageShortfall', 'gatherCoverage', 'printCoverageParts', 'runCoverageCommand']
COVERAGE_LINES = re.compile(r"ScanCoverage|gatherCoverage\(|coverageShortfall\(|\$coverageWasGathered|\$coverageIsWhole|\$probeWasAsked|runCoverageCommand\(|ProtectionCategories|PartCategories|'--probe'|'app-coverage'")
COVERAGE_HOSTS = ['verifyGlobals', 'resetScanRecord', 'performScan', 'writeScanReport', 'applicationArgumentHandler']
COVERAGE_SUITES = ['test_hrprotect_coverage-cli.php', 'test_hrprotect_scan-cli.php', 'test_hrprotect_events-cli.php', 'test_hrprotect_detach-cli.php']
# / Every suite, the quickest first. The suites of a mutant are run in this order, so that most mutants are killed in a moment.
BY_COST = ['test_hrprotect_check-cli.php', 'test_hrprotect_coverage-cli.php', 'test_hrprotect_schedule-cli.php', 'test_hrprotect_scan-cli.php', 'test_hrprotect_events-cli.php', 'test_hrprotect_detach-cli.php']
# / In the place of a list of suites: the suites of a mutant are the ones that lift its function out of the tree.
LIFTED = 'the suites that lift it'
# / The functions no suite lifts. None is changed, because nothing here would notice. The end to end tests run each.
# / A function that joins them, or leaves them, stops the run until this list says so.
NOT_LIFTED = {'protectCore.php': ['verifyInstallation', 'verifyInputs', 'getSandboxProfiles', 'applicationConfigModel', 'runScanCommand', 'runQuarantineCommand']}
WORDS = [("'info'", "'low'"), ("'low'", "'medium'"), ("'medium'", "'high'"), ("'high'", "'critical'"), ("'critical'", "'info'"),
         ("'ready'", "'off'"), ("'off'", "'detached'"), ("'detached'", "'refused'"), ("'refused'", "'unable'"), ("'unable'", "'ready'"),
         ("'not installed'", "'no version'"), ("'no version'", "'not installed'"), ("'quarantined'", "'left'"), ("'left'", "'reported'"),
         ("'clean'", "'infected'"), ("'infected'", "'suspicious'"), ("'suspicious'", "'incomplete'"), ("'incomplete'", "'clean'"),
         ("'running'", "'finished'"), ("'finished'", "'running'"), ("'quarantine'", "'report'"), ("'report'", "'quarantine'"),
         ("'confined'", "'host'"), ("'host'", "'confined'")]


def stop(reason):
    sys.stderr.write('STOPPED. ' + reason + ' Nothing was run. See Documentation/Build/Tests/README_HRPROTECT.txt.\n')
    sys.exit(4)


def mount_of(path):
    # / The mount a path is on, as its mount point & the kind of filesystem. The longest mount point that holds the path wins,
    # / & of two alike the later one, which is the one on top.
    best = ('', '')
    for line in open('/proc/self/mountinfo', encoding='utf-8', errors='replace'):
        left, _, right = line.partition(' - ')
        point = left.split(' ')[4]
        if (path == point or path.startswith(point.rstrip('/') + '/')) and len(point) >= len(best[0]):
            best = (point, right.split(' ')[0])
    return best


def masked(line):
    # / The line with what is inside quotation marks blanked out, so that nothing is changed inside text.
    out, quote, index = [], '', 0
    while index < len(line):
        char = line[index]
        if quote:
            if char == '\\' and index + 1 < len(line):
                out.append('  ')
                index += 2
                continue
            out.append(char if char == quote else ' ')
            if char == quote:
                quote = ''
        else:
            out.append(char)
            if char in '\'"':
                quote = char
        index += 1
    return ''.join(out)


def raised(found):
    text = found.group(0)
    if len(text) > 1 and text.startswith('0'):
        return '0' + format(int(text, 8) + 1, 'o')
    return str(int(text) + 1)


OPERATORS = [
    (re.compile(r'==='), '!=='),
    (re.compile(r'!=='), '==='),
    (re.compile(r' && '), ' or '),
    (re.compile(r' or '), ' && '),
    (re.compile(r'(?<![<>=!-])>=(?!=)'), '<'),
    (re.compile(r'(?<![<>=!-])<=(?!=)'), '>'),
    (re.compile(r'(?<![<>=!?-])>(?![=>])'), '<='),
    (re.compile(r'(?<![<>=!])<(?![=<?])'), '>='),
    (re.compile(r'\bTRUE\b'), 'FALSE'),
    (re.compile(r'\bFALSE\b'), 'TRUE'),
    (re.compile(r'(?<![\w$.\'"])\d+(?![\w.\'"])'), raised),
    (re.compile(r'!(?=[$\w(])'), ''),
    (re.compile(r'\bcontinue;'), ';'),
    (re.compile(r'\bbreak;'), ';'),
    (re.compile(r'\+\+'), '--'),
    (re.compile(r' \+ '), ' - '),
    (re.compile(r' - '), ' + '),
    (re.compile(r'\bwarningEntry\('), 'logEntry('),
    (re.compile(r'= noteEvent\('), '= FALSE && noteEvent('),
    (re.compile(r'= noteScanFailure\('), '= FALSE && noteScanFailure('),
]


def function_ranges(lines, names):
    ranges = {}
    for index, line in enumerate(lines):
        found = re.match(r'function (\w+)\(', line)
        if found and (names is None or found.group(1) in names):
            end = next(i for i in range(index + 1, len(lines)) if lines[i].startswith('// / ----'))
            ranges[found.group(1)] = (index + 1, end)
    return ranges


def eligible(line):
    text = line.strip()
    return text != '' and not text.startswith('//') and not text.startswith('global ') and 'purgeSensitiveMemory(' not in text and not text.startswith('function ') and 'die(' not in text


def mutants_of(tree, relative, names, hosts, host_lines):
    lines = open(os.path.join(tree, relative), encoding='utf-8').read().split('\n')
    wanted = []
    for name, (start, end) in sorted(function_ranges(lines, names).items()):
        wanted += [(index, name) for index in range(start, end)]
    if hosts:
        for name, (start, end) in sorted(function_ranges(lines, hosts).items()):
            wanted += [(index, name) for index in range(start, end) if host_lines.search(lines[index])]
    made = []
    for index, name in sorted(set(wanted)):
        line = lines[index]
        if not eligible(line):
            continue
        blank = masked(line)
        for pattern, replacement in OPERATORS:
            for found in pattern.finditer(blank):
                new = replacement(found) if callable(replacement) else replacement
                changed = line[:found.start()] + new + line[found.end():]
                made.append((relative, index, name, found.group(0) + ' -> ' + (new if new != '' else 'nothing'), found.start(), changed))
        for old, new in WORDS:
            for found in re.finditer(re.escape(old), line):
                changed = line[:found.start()] + new + line[found.end():]
                made.append((relative, index, name, old + ' -> ' + new, found.start(), changed))
    return lines, made


def lifting_suites():
    # / Which suites lift each function out of the tree, read from each suite's own calls of liftFunctions() & of liftFunctionsInto().
    # / The names are the first array of a call. The second is the calls the suite expects, & names nothing that is lifted.
    # / What liftFunctionsInto() is handed before that array is a namespace & a file, & neither is an array.
    lifted = {}
    for suite in BY_COST:
        source = open(os.path.join(HERE, suite), encoding='utf-8').read()
        for call in re.finditer(r'liftFunctions(?:Into)?\(', source):
            first = re.search(r'\barray\(', source[call.end():])
            if not first:
                continue
            begin = call.end() + first.end()
            depth, index = 1, begin
            while depth > 0 and index < len(source):
                depth += {'(': 1, ')': -1}.get(source[index], 0)
                index += 1
            for name in re.findall(r"'(\w+)'", source[begin:index]):
                if suite not in lifted.setdefault(name, []):
                    lifted[name].append(suite)
    return lifted


def run_suite(suite, tree, first_failure_ends_it):
    environment = dict(os.environ)
    if first_failure_ends_it:
        environment['HRP_STOP_AT_FIRST_FAILURE'] = '1'
    # / The runner is the Engine's own from v0.0.9, & it is the one the tree that was named carries, which no mutant changes. It is run from the copy's root.
    command = ['bash', RUNNER, 'php', '-d', 'memory_limit=' + SUITE_MEMORY, os.path.join(HERE, suite), tree]
    try:
        done = subprocess.run(command, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, stdin=subprocess.DEVNULL, env=environment, timeout=120, cwd=tree)
        return done.returncode, done.stdout.decode('utf-8', 'replace')
    except subprocess.TimeoutExpired as late:
        return 124, (late.stdout or b'').decode('utf-8', 'replace')


def explained_mutants():
    # / Reads Documentation/Build/Tests/hrprotect-mutate-explained.txt. A block is a reason, on lines that begin with #, & then the mutants it explains, one to a line:
    # / FILE | FUNCTION | CHANGE | THE LINE AS IT RAN. A blank line ends a block. A mutant with no reason above it stops the run.
    found = {}
    if not os.path.isfile(EXPLAINED):
        return found
    reason = []
    for number, line in enumerate(open(EXPLAINED, encoding='utf-8').read().split('\n'), 1):
        if line.strip() == '':
            reason = []
        elif line.startswith('#'):
            reason.append(line[1:].strip())
        else:
            parts = line.split(' | ', 3)
            if len(parts) != 4 or not ' '.join(reason).strip():
                stop('Line %d of %s is not a mutant beneath a reason.' % (number, EXPLAINED))
            found[(parts[0].strip(), parts[1].strip(), parts[2].strip(), parts[3].strip())] = ' '.join(reason).strip()
    return found


def judge(status, said):
    # / What a run of a suite says of a mutant: it passed, it killed the mutant, or the run itself is not to be believed.
    if status == 0:
        return 'passed'
    if status == 4 and ('runs only inside' in said or 'can be written here' in said or 'not where its name says' in said):
        return 'broken run'
    return 'killed'


def run_guards(tree, free):
    # / Makes each mutant of Documentation/Build/Tests/hrprotect-mutate-guards.json in turn & runs the two suites of the scan against it. Each is one guard broken by hand.
    # / A suite that fails is run a second time, & only one that fails twice has killed anything. A check that fails now & then would
    # / otherwise kill a mutant it never looked at, & such a suite is reported so that it is mended. Every one of these must be killed.
    table = json.load(open(GUARDS, encoding='utf-8'))
    sources = {}
    for mutant in table:
        if mutant['file'] not in sources:
            sources[mutant['file']] = open(os.path.join(tree, mutant['file']), encoding='utf-8', newline='').read()
    print('%d mutants written by hand, of %d file(s) of %s.' % (len(table), len(sources), tree))
    results = {'killed': [], 'survived': [], 'not made': [], 'unsteady': [], 'broken run': []}
    killers = {}
    lock = threading.Lock()
    pending = queue.Queue()
    for mutant in table:
        pending.put(mutant)
    began = time.time()

    def work():
        while True:
            try:
                mutant = pending.get_nowait()
            except queue.Empty:
                return
            copy = free.get()
            path = os.path.join(copy, mutant['file'])
            source = sources[mutant['file']]
            verdict, killer, unsteady = 'survived', '', []
            if source.count(mutant['old']) != 1:
                verdict = 'not made'
                unsteady = ['its text is found %d times in %s, & not once' % (source.count(mutant['old']), mutant['file'])]
            else:
                open(path, 'w', encoding='utf-8', newline='').write(source.replace(mutant['old'], mutant['new']))
                parsed = subprocess.run(['php', '-l', path], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, stdin=subprocess.DEVNULL)
                if parsed.returncode != 0:
                    verdict = 'not made'
                    unsteady = ['it does not parse']
                else:
                    for suite in GUARD_SUITES:
                        status, said = run_suite(suite, copy, True)
                        outcome = judge(status, said)
                        if outcome == 'killed':
                            again, said_again = run_suite(suite, copy, True)
                            outcome = judge(again, said_again)
                            if outcome == 'passed':
                                unsteady.append('%s failed once & passed once: %s' % (suite, said.strip().split('\n')[-1][:300]))
                        if outcome != 'passed':
                            verdict, killer = outcome, suite
                            break
                open(path, 'w', encoding='utf-8', newline='').write(source)
            free.put(copy)
            with lock:
                results[verdict].append((mutant['file'], mutant['what'], unsteady))
                if verdict == 'killed':
                    killers[killer] = killers.get(killer, 0) + 1
                if unsteady and verdict != 'not made':
                    results['unsteady'].append((mutant['file'], mutant['what'], unsteady))
                done = len(results['killed']) + len(results['survived']) + len(results['not made']) + len(results['broken run'])
                if done % 25 == 0:
                    print('  %d of %d: %d killed, %d survived, after %d seconds.' % (done, len(table), len(results['killed']), len(results['survived']), time.time() - began))
                    sys.stdout.flush()

    # / Two at a time & no more. The suite of a scan in the background times what it starts, & is not to be crowded.
    threads = [threading.Thread(target=work) for number in range(max(1, min(2, os.cpu_count() or 1)))]
    for thread in threads:
        thread.start()
    for thread in threads:
        thread.join()
    print('%d mutants written by hand were run in %d seconds. %d killed, %d survived, %d could not be made.' % (len(table), time.time() - began, len(results['killed']), len(results['survived']), len(results['not made'])))
    print('  Killed first by ' + ', '.join('%s %d' % (suite, killers[suite]) for suite in GUARD_SUITES if suite in killers) + '.')
    for relative, what, notes in sorted(results['survived']):
        print('  SURVIVED  %s  %s' % (relative, what))
    for relative, what, notes in sorted(results['not made']):
        print('  NOT MADE  %s  %s  (%s)' % (relative, what, '; '.join(notes)))
    for relative, what, notes in sorted(results['unsteady']):
        print('  UNSTEADY  %s  %s  (%s)' % (relative, what, '; '.join(notes)))
    if results['broken run']:
        print('%d run(s) could not be believed, because a suite stopped over where it was & not over the code.' % len(results['broken run']))
        return 4
    return 0 if not results['survived'] and not results['not made'] and not results['unsteady'] else 1


def main():
    global RUNNER
    arguments = [a for a in sys.argv[1:] if not a.startswith('--')]
    want_lines = '--guards' not in sys.argv
    want_guards = '--lines' not in sys.argv
    function = sys.argv[sys.argv.index('--function') + 1] if '--function' in sys.argv and sys.argv.index('--function') + 1 < len(sys.argv) else ''
    if function:
        arguments = [a for a in arguments if a != function]
    tree = arguments[0] if arguments else ''
    if os.environ.get('HRP_CONTAINED') != '1' or os.environ.get('HRP_INSTALL') != '1':
        stop('This runs only inside the contained-install.sh the tree carries, in Documentation/Build/Tests.')
    if os.geteuid() != 0:
        stop('It is not running as root.')
    if os.access('/', os.W_OK):
        stop('The filesystem root can be written here.')
    if mount_of('/DATA') != ('/DATA', 'tmpfs'):
        stop('/DATA is not memory made for this run.')
    if not tree.startswith('/') or not os.path.isfile(os.path.join(tree, 'protectCore.php')) or os.path.realpath(tree) != tree:
        stop('Name the tree from the filesystem root, by its own path.')
    if os.access(os.path.join(tree, 'protectCore.php'), os.W_OK):
        stop(tree + ' can be written here.')
    RUNNER = os.path.join(tree, 'Documentation', 'Build', 'Tests', 'contained.sh')
    if not os.path.isfile(RUNNER):
        stop(tree + ' carries no Documentation/Build/Tests/contained.sh, which is the Engine\'s runner.')
    if os.path.exists(WORK):
        stop(WORK + ' is already there.')
    explained = explained_mutants()
    targets = [('protectCore.php', ENTRY_FUNCTIONS, ENTRY_HOSTS, ENTRY_LINES, ['test_hrprotect_events-cli.php']),
               ('protectCore.php', SCAN_FUNCTIONS, SCAN_HOSTS, SCAN_LINES, SCAN_SUITES),
               ('protectCore.php', COVERAGE_FUNCTIONS, COVERAGE_HOSTS, COVERAGE_LINES, COVERAGE_SUITES)]
    # / The whole of protectCore.php is changed as well, from the work that followed v0.0.6. A line that one of the three targets above
    # / names is changed once, & is run against the suites that target names as well as the suites that lift its function.
    targets.append(('protectCore.php', None, None, None, LIFTED))
    lifted = lifting_suites()
    unlifted = {}
    # / A line two targets name is changed once, & is run against the suites of both.
    suites_of = {}
    originals = {}
    # / The functions this run changes every line of. Only of one of these can it be said that a mutant a reason explains was not made.
    whole = set()
    for relative, names, hosts, host_lines, suites in targets:
        if not want_lines:
            continue
        lines, made = mutants_of(tree, relative, names, hosts, host_lines)
        originals[relative] = lines
        # / A function a list names & its file does not hold was renamed or taken out, & would be changed by no run & missed by nobody.
        held = function_ranges(lines, None)
        for listed in (names or []) + (hosts or []):
            if listed not in held:
                stop('%s holds no function %s, which Documentation/Build/Tests/hrprotect-mutate.py names as one to change.' % (relative, listed))
        whole.update((relative, name) for name in function_ranges(lines, names) if (not function or name == function) and (suites is not LIFTED or lifted.get(name)))
        if suites is LIFTED:
            unlifted.setdefault(relative, set()).update(name for name in function_ranges(lines, names) if not lifted.get(name))
        for mutant in made:
            if function and mutant[2] != function:
                continue
            wanted = lifted.get(mutant[2], []) if suites is LIFTED else suites
            if not wanted:
                continue
            known = suites_of.setdefault(mutant, [])
            known += [suite for suite in wanted if suite not in known]
    plan = sorted((mutant, [suite for suite in BY_COST if suite in suites]) for mutant, suites in suites_of.items())
    # / A function no suite lifts is named in NOT_LIFTED, or the run stops. So is one that is named there & is lifted after all.
    for relative in sorted(unlifted):
        named = set(NOT_LIFTED.get(relative, []))
        found = unlifted[relative]
        if want_lines and not function and found != named:
            stop('The functions of %s no suite lifts are not the ones NOT_LIFTED names. Not named: %s. Named & lifted, or gone: %s.' % (relative, ', '.join(sorted(found - named)) or 'none', ', '.join(sorted(named - found)) or 'none'))
        if want_lines and found:
            print('%d function(s) of %s are lifted by no suite & are not changed: %s.' % (len(found), relative, ', '.join(sorted(found))))
    line_suites = [suite for suite in SUITES + GUARD_SUITES if any(suite in suites for mutant, suites in plan)]
    if want_lines:
        print('%d mutants of %d file(s) of %s.' % (len(plan), len(originals), tree))
    if '--list' in sys.argv:
        for (relative, index, name, what, column, changed), suites in plan:
            print('  %s:%d %s()  %s' % (relative, index + 1, name, what))
        return 0
    # / Two at a time & no more where the suite of a scan in the background is among them. It times what it starts, & is not to be crowded.
    workers = max(1, min(2 if 'test_hrprotect_detach-cli.php' in line_suites else 4, os.cpu_count() or 1))
    os.makedirs(WORK)
    free = queue.Queue()
    for number in range(workers):
        copy = os.path.join(WORK, 'w%d' % number)
        os.makedirs(copy)
        if subprocess.run(['cp', '-a', tree + '/.', copy + '/']).returncode != 0:
            stop('The tree could not be copied into memory.')
        free.put(copy)
    # / The suites must pass against a copy nothing was changed in, or nothing they say of a mutant means anything.
    first = free.get()
    for suite in [suite for suite in SUITES + GUARD_SUITES if (want_lines and suite in line_suites) or (want_guards and suite in GUARD_SUITES)]:
        status, said = run_suite(suite, first, False)
        if status != 0:
            sys.stdout.write(said[-2000:])
            stop(suite + ' does not pass against the tree as it is, so no mutant was made.')
        print('  ' + said.strip().split('\n')[-1])
    free.put(first)
    results = {'killed': [], 'survived': [], 'unparsable': [], 'broken run': []}
    unsteady = []
    lock = threading.Lock()
    pending = queue.Queue()
    for item in plan:
        pending.put(item)
    began = time.time()

    def work():
        while True:
            try:
                (relative, index, name, what, column, changed), suites = pending.get_nowait()
            except queue.Empty:
                return
            copy = free.get()
            path = os.path.join(copy, relative)
            lines = list(originals[relative])
            lines[index] = changed
            open(path, 'w', encoding='utf-8', newline='').write('\n'.join(lines))
            verdict = 'survived'
            notes = []
            parsed = subprocess.run(['php', '-l', path], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, stdin=subprocess.DEVNULL)
            if parsed.returncode != 0:
                verdict = 'unparsable'
            else:
                for suite in suites:
                    status, said = run_suite(suite, copy, True)
                    outcome = judge(status, said)
                    # / A suite that fails is run a second time, as it is for a guard broken by hand, & only one that fails twice has killed anything.
                    # / A check that fails now & then would otherwise kill a mutant it never looked at, & hide a survivor. One that ran out of time is not run again.
                    if outcome == 'killed' and status != 124:
                        again, said_again = run_suite(suite, copy, True)
                        outcome = judge(again, said_again)
                        if outcome == 'passed':
                            notes.append('%s failed once & passed once: %s' % (suite, ' / '.join(said.strip().split('\n')[-2:])[:400]))
                    if outcome != 'passed':
                        verdict = outcome
                        break
            open(path, 'w', encoding='utf-8', newline='').write('\n'.join(originals[relative]))
            free.put(copy)
            with lock:
                if notes:
                    unsteady.append((relative, index, name, what, notes))
                results[verdict].append((relative, index, name, what, originals[relative][index].strip(), changed.strip()))
                done = sum(len(found) for found in results.values())
                if done % 50 == 0:
                    print('  %d of %d: %d killed, %d survived, after %d seconds.' % (done, len(plan), len(results['killed']), len(results['survived']), time.time() - began))
                    sys.stdout.flush()

    threads = [threading.Thread(target=work) for number in range(workers)]
    for thread in threads:
        thread.start()
    for thread in threads:
        thread.join()
    counted = len(results['killed']) + len(results['survived'])
    if want_lines:
        print('%d mutants were run in %d seconds. %d killed, %d survived. %d more would not parse & were not counted.' % (counted, time.time() - began, len(results['killed']), len(results['survived']), len(results['unparsable'])))
    # / A change is written with spaces round it where it is a word between two others, & a line of the file is read without them.
    unexplained = [found for found in sorted(results['survived']) if (found[0], found[2], found[3].strip(), found[5]) not in explained]
    survivors = set((found[0], found[2], found[3].strip(), found[5]) for found in results['survived'])
    # / A reason is stale where this run made its mutant & the mutant did not survive, or where this run changes every line of its function
    # / & made no such mutant. A reason for a mutant only another run makes, as a run of one function leaves out those of every other, is not judged here.
    was_made = set((mutant[0], mutant[2], mutant[3].strip(), mutant[5].strip()) for mutant, suites in plan)
    stale = sorted(key for key in explained if key not in survivors and (key in was_made or (key[0], key[1]) in whole))
    if want_lines:
        print('Of the %d that survived, %d are explained in %s & %d are not.' % (len(results['survived']), len(results['survived']) - len(unexplained), os.path.basename(EXPLAINED), len(unexplained)))
    for relative, index, name, what, before, after in sorted(results['survived']):
        if (relative, name, what.strip(), after) in explained:
            print('  explained  %s:%d %s()  %s' % (relative, index + 1, name, what))
    for relative, index, name, what, before, after in unexplained:
        print('  SURVIVED  %s:%d %s()  %s' % (relative, index + 1, name, what))
        print('            was  ' + before[:230])
        print('            ran  ' + after[:230])
        print('            as it would be explained  %s | %s | %s | %s' % (relative, name, what.strip(), after))
    for key in stale:
        print('  EXPLAINS NOTHING  %s | %s | %s | %s' % key)
    if stale:
        print('%d line(s) of %s explain a mutant that did not survive or was not made. Take each out, or it will hide the next one.' % (len(stale), os.path.basename(EXPLAINED)))
    for relative, index, name, what, notes in sorted(unsteady):
        print('  UNSTEADY  %s:%d %s()  %s  (%s)' % (relative, index + 1, name, what, '; '.join(notes)))
    if unsteady:
        print('%d mutant(s) met a suite that failed once & passed once. Such a check proves nothing until it is mended.' % len(unsteady))
    lines_status = 0 if not unexplained and not stale and not unsteady else 1
    if results['broken run']:
        print('%d run(s) could not be believed, because a suite stopped over where it was & not over the code.' % len(results['broken run']))
        lines_status = 4
    guards_status = run_guards(tree, free) if want_guards else 0
    return max(lines_status, guards_status)


sys.exit(main())
