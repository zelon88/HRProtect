#!/usr/bin/env python3
# / HRProtect v1.0.1 on the HRProprietary Engine v5.1.7. Plants one declared fault at a time in a copy of the tree, & sees the tool that should catch it fail.
# /
# /   sudo python3 -I -B Documentation/Build/Tests/hrprotect-plant.py TREE ENGINE EARLIER SCRATCH [--faults=FILE] [--only=ID[,ID]] [--list]
# /
# / A check that has never failed has proven nothing. hrprotect-mutate.py proves the six unit suites, by changing protectCore.php by rule.
# / This proves what that cannot: the three runners, the runner of the suites, the adoption check, the two checkers of the Engine's that
# / HRProtect changed, the suite of one of them, a check of a unit suite that reads a file other than protectCore.php, &, from v1.0.1,
# / the Engine's suite of the Quarantine pipeline, which HRProtect changed with the pipeline.
# /
# / TREE is the tree under test, ENGINE the HRProprietary Engine's own tree & EARLIER the tree of the release before. Each is read & never changed.
# / SCRATCH is a folder that does not exist yet. This makes it, writes in it alone, & leaves it there. It removes nothing & renames nothing.
# / Every account must be able to read SCRATCH, because the message checker gives up root, & it must not be beneath a folder the Engine's
# / runners lay memory over or refuse: /tmp, /DATA, /var/www/html, /mnt, /run or /sys.
# /
# / The faults are declared in Documentation/Build/Tests/hrprotect-faults.json. Each names the tool that must catch it, a file of the tree, the text
# / it is found by, which that file must hold exactly once, the text put in its place, & a line the tool must then print.
# / A fault whose text is not found exactly once stops nothing else & is counted as not caught, so the list cannot fall behind the tree.
# / One marked as a control changes nothing its tool reads, & its tool must still pass.
# / --faults=FILE names another list of the tree's, from its root. Documentation/Build/Tests/hrprotect-faults-check.json is this tool's own
# / proof: five entries that must come out as one of each thing this can say of an entry, after which it must exit 1.
# / --only=ID plants the entries named & no other. --list prints what is declared & plants nothing.
# /
# / What it does, for each tool that has a fault:
# /   1. The tool is run against the copy as it is, by the command its entry in README_HRPROTECT.txt gives, & must exit 0.
# /   2. Each fault is planted in turn. The tool is run, & must exit other than 0 & print the line. The file is then written back as it was.
# /   3. The copy is compared with TREE, byte for byte & mode for mode, & the tool is run once more & must exit 0.
# / What each run printed is kept in SCRATCH/runs, one file for each.
# /
# / It exits 0 only where every fault was caught, every control held, every tool passed before its first fault & after its last, & the copy
# / is TREE again at the end. It exits 1 otherwise, & 4 where it stopped before it ran anything, which its first line then says.
# /
# / What it cannot see: a fault nobody declared. It shows that each tool can fail, & not that it fails wherever it should.
import json
import os
import shutil
import subprocess
import sys
import time

sys.dont_write_bytecode = True
# / Each line is written as it is printed, so a run that is watched through a file shows where it is.
sys.stdout.reconfigure(line_buffering=True)
TESTS = 'Documentation/Build/Tests/'
FAULTS_FILE = TESTS + 'hrprotect-faults.json'
# / A word of a command that is this is replaced, for each run, by the name of a folder beneath SCRATCH that does not exist yet.
FRESH = '<a folder that does not exist yet>'
REFUSED_PLACES = ('/tmp', '/DATA', '/var/www/html', '/mnt', '/run', '/sys', '/proc', '/dev')
RUN_LIMIT = 1800


def stop(reason):
    print('STOPPED. ' + reason + ' Nothing was run. See ' + TESTS + 'README_HRPROTECT.txt.')
    sys.exit(4)


def tool_commands(copy, engine, earlier):
    # / Each is the command README_HRPROTECT.txt declares for the tool, typed in the root of the copy, with the copy as the tree.
    return {
        'test_hrprotect_events-cli.php': ['bash', TESTS + 'contained.sh', 'php', TESTS + 'test_hrprotect_events-cli.php', copy],
        'test_messages-cli.php': ['bash', TESTS + 'contained.sh', 'php', TESTS + 'test_messages-cli.php'],
        'test_quarantine-cli.php': ['bash', TESTS + 'contained.sh', 'php', TESTS + 'test_quarantine-cli.php'],
        'hrprotect-suites.sh': ['bash', TESTS + 'hrprotect-suites.sh', FRESH],
        'engine-doccheck.py': ['python3', '-I', '-B', 'Documentation/Build/engine-doccheck.py'],
        'engine-messages-cli.php': ['php', 'Documentation/Build/engine-messages-cli.php'],
        'check_adoption.py': ['python3', '-I', '-B', 'Documentation/Build/Adoption/check_adoption.py', engine, copy],
        'hrprotect-upgrade.sh': ['bash', TESTS + 'contained-install.sh', 'bash', TESTS + 'hrprotect-upgrade.sh', earlier, copy],
        'hrprotect-stop-as-systemd.sh': ['bash', TESTS + 'contained-install.sh', 'bash', TESTS + 'hrprotect-stop-as-systemd.sh', copy],
        'hrprotect-e2e.sh': ['bash', TESTS + 'contained-install.sh', 'bash', TESTS + 'hrprotect-e2e.sh', copy, engine],
    }


def read_faults(tree, named):
    # / The list is read from the tree under test, & every entry is held to its shape before anything is run.
    try:
        faults = json.load(open(os.path.join(tree, named), encoding='utf-8'))
    except (OSError, ValueError) as error:
        stop(named + ' could not be read: ' + str(error) + '.')
    if not isinstance(faults, list) or not all(isinstance(fault, dict) for fault in faults):
        stop(named + ' is not a list of entries.')
    seen = set()
    for fault in faults:
        for key in ('id', 'tool', 'file', 'find', 'what'):
            if not isinstance(fault.get(key), str) or fault[key] == '':
                stop('An entry of ' + named + ' lacks ' + key + ': ' + json.dumps(fault)[:120] + '.')
        # / The text put in place may be nothing, which takes the text out.
        if not isinstance(fault.get('put'), str):
            stop('An entry of ' + named + ' lacks put: ' + json.dumps(fault)[:120] + '.')
        if fault['id'] in seen:
            stop(named + ' names ' + fault['id'] + ' twice.')
        seen.add(fault['id'])
        if fault['find'] == fault['put']:
            stop(fault['id'] + ' puts back the text it finds, so it plants nothing.')
        if not fault.get('control', False) and (not isinstance(fault.get('expect'), str) or fault['expect'] == ''):
            stop(fault['id'] + ' names no line its tool must print.')
        if os.path.isabs(fault['file']) or '..' in fault['file'].split('/'):
            stop(fault['id'] + ' names a file outside the tree.')
    return faults


def files_of(root):
    # / Every file beneath a folder, with its mode & what it holds. A link is read as where it points & not followed.
    # / A checkout's own .git, a folder or the file a worktree has in its place, is no part of the tree. It is not compared.
    found = {}
    for base, folders, names in os.walk(root):
        if base == root and '.git' in folders:
            folders.remove('.git')
        if base == root and '.git' in names:
            names.remove('.git')
        for name in names:
            path = os.path.join(base, name)
            status = os.lstat(path)
            relative = os.path.relpath(path, root)
            if os.path.islink(path):
                found[relative] = (status.st_mode, os.readlink(path).encode())
            else:
                found[relative] = (status.st_mode, open(path, 'rb').read())
    return found


def differences(tree, copy):
    ours, theirs = files_of(tree), files_of(copy)
    return sorted(name for name in set(ours) | set(theirs) if ours.get(name) != theirs.get(name))


def run_tool(command, copy, kept_as):
    # / One run of a tool, in the root of the copy. Returns its exit status, what it printed & how long it took. A run past the limit is ended.
    # / A tool that makes a folder of its own is handed one beside the file its output is kept in, named for that file.
    command = [kept_as[:-len('.txt')] + '.made' if word == FRESH else word for word in command]
    started = time.time()
    try:
        done = subprocess.run(command, cwd=copy, stdin=subprocess.DEVNULL, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, timeout=RUN_LIMIT)
        status, printed = done.returncode, done.stdout.decode('utf-8', 'replace')
    except subprocess.TimeoutExpired as late:
        status, printed = -1, (late.stdout or b'').decode('utf-8', 'replace') + '\nENDED. It ran past ' + str(RUN_LIMIT) + ' seconds.\n'
    open(kept_as, 'w', encoding='utf-8').write(printed)
    return status, printed, int(time.time() - started)


def main():
    words = [word for word in sys.argv[1:] if not word.startswith('--')]
    only = None
    listing = False
    named = FAULTS_FILE
    for word in sys.argv[1:]:
        if word == '--list':
            listing = True
        elif word.startswith('--faults='):
            named = word[len('--faults='):]
            if named == '' or os.path.isabs(named) or '..' in named.split('/'):
                stop('--faults names a list of the tree\'s, from its root.')
        elif word == '--only':
            stop('--only is typed as --only=ID or --only=ID,ID.')
        elif word.startswith('--only='):
            only = set(word[len('--only='):].split(','))
        elif word.startswith('--'):
            stop(word + ' is not a word this takes.')
    if len(words) != 4:
        stop('It is typed as  hrprotect-plant.py TREE ENGINE EARLIER SCRATCH , each named from the filesystem root.')
    tree, engine, earlier, scratch = [word.rstrip('/') for word in words]
    for name, path in (('TREE', tree), ('ENGINE', engine), ('EARLIER', earlier), ('SCRATCH', scratch)):
        if not os.path.isabs(path) or os.path.realpath(path) != path:
            stop(name + ' is not named from the filesystem root, or has a link in its name.')
    for name, path, marker in (('TREE', tree, 'protectCore.php'), ('ENGINE', engine, 'Resources/Kernel/kernel.php'), ('EARLIER', earlier, 'protectCore.php')):
        if not os.path.isfile(os.path.join(path, marker)):
            stop(name + ' holds no ' + marker + '.')
    faults = read_faults(tree, named)
    if only is not None:
        unknown = only - set(fault['id'] for fault in faults)
        if unknown:
            stop(named + ' declares no ' + ', '.join(sorted(unknown)) + '.')
        faults = [fault for fault in faults if fault['id'] in only]
    commands = tool_commands(os.path.join(scratch, 'tree'), engine, earlier)
    for fault in faults:
        if fault['tool'] not in commands:
            stop(fault['id'] + ' names ' + fault['tool'] + ', which is not a tool this runs.')
    if listing:
        for fault in faults:
            print('%-9s %-30s %-52s %s' % (fault['id'], fault['tool'], fault['file'], ('A control. ' if fault.get('control', False) else '') + fault['what']))
        print(str(len(faults)) + ' declared.')
        sys.exit(0)
    if os.geteuid() != 0:
        stop('It is not running as root, & the runners need root.')
    if os.path.lexists(scratch):
        stop(scratch + ' is already there. SCRATCH is a folder this makes.')
    if any(scratch == place or scratch.startswith(place + '/') for place in REFUSED_PLACES):
        stop(scratch + ' is beneath a folder the runners lay memory over or refuse.')
    parent = os.path.dirname(scratch)
    if not os.path.isdir(parent):
        stop(parent + ' is not a folder.')
    climbing = parent
    while True:
        if not os.stat(climbing).st_mode & 0o005 == 0o005:
            stop(climbing + ' cannot be read by every account, so the message checker could not read the copy.')
        if climbing == '/':
            break
        climbing = os.path.dirname(climbing)
    copy = os.path.join(scratch, 'tree')
    kept = os.path.join(scratch, 'runs')
    os.mkdir(scratch, 0o755)
    os.chmod(scratch, 0o755)
    os.mkdir(kept, 0o755)
    # / Nor is it copied, at the root of the tree. A file of that name anywhere else is the tree's own.
    shutil.copytree(tree, copy, symlinks=True, ignore=lambda folder, names: ['.git'] if folder == tree and '.git' in names else [])
    unlike = differences(tree, copy)
    if unlike:
        print('STOPPED. The copy at ' + copy + ' is not the tree, in ' + unlike[0] + ' & ' + str(len(unlike) - 1) + ' more. No tool was run.')
        sys.exit(4)
    print('Planting the ' + str(len(faults)) + ' entries of ' + named + ' in ' + copy + ', a copy of ' + tree + '.')
    caught = missed = controls = held = 0
    tools_run = tools_sound = 0
    for tool, command in commands.items():
        mine = [fault for fault in faults if fault['tool'] == tool]
        if not mine:
            continue
        tools_run += 1
        status, printed, took = run_tool(command, copy, os.path.join(kept, tool + '.before.txt'))
        if status != 0:
            print('%-30s DOES NOT PASS against the copy as it is, with status %d, so none of its %d fault(s) was planted.' % (tool, status, len(mine)))
            missed += sum(1 for fault in mine if not fault.get('control', False))
            controls += sum(1 for fault in mine if fault.get('control', False))
            continue
        print('%-30s passes against the copy as it is, in %d s.' % (tool, took))
        for fault in mine:
            control = fault.get('control', False)
            path = os.path.join(copy, fault['file'])
            if control:
                controls += 1
            try:
                original = open(path, 'rb').read()
            except OSError:
                original = None
            count = original.count(fault['find'].encode('utf-8')) if original is not None else 0
            if count != 1:
                print('  %-9s NOT PLANTED. %s holds the text it is found by %d time(s).' % (fault['id'], fault['file'], count))
                if not control:
                    missed += 1
                continue
            mode = os.stat(path).st_mode
            open(path, 'wb').write(original.replace(fault['find'].encode('utf-8'), fault['put'].encode('utf-8')))
            os.chmod(path, mode & 0o7777)
            status, printed, took = run_tool(command, copy, os.path.join(kept, fault['id'] + '.txt'))
            open(path, 'wb').write(original)
            os.chmod(path, mode & 0o7777)
            if control:
                if status == 0:
                    held += 1
                    print('  %-9s HELD. A control, & the tool still passes.   %s' % (fault['id'], fault['what']))
                else:
                    print('  %-9s DID NOT HOLD. A control, & the tool left with status %d.   %s' % (fault['id'], status, fault['what']))
            elif status != 0 and fault['expect'] in printed:
                caught += 1
                print('  %-9s CAUGHT, with status %d & the line it names, in %d s.   %s' % (fault['id'], status, took, fault['what']))
            else:
                missed += 1
                reason = 'the tool passed' if status == 0 else 'status %d, without the line it names' % status
                print('  %-9s NOT CAUGHT: %s.   %s' % (fault['id'], reason, fault['what']))
        unlike = differences(tree, copy)
        status, printed, took = run_tool(command, copy, os.path.join(kept, tool + '.after.txt'))
        if unlike:
            print('%-30s THE COPY IS NOT THE TREE AGAIN, in %s.' % (tool, ', '.join(unlike[:3])))
        elif status != 0:
            print('%-30s DOES NOT PASS AGAIN with every file put back, with status %d.' % (tool, status))
        else:
            tools_sound += 1
            print('%-30s passes again with every file put back, byte for byte, in %d s.' % (tool, took))
    planted = caught + missed
    print('%d fault(s): %d caught & %d not. %d control(s): %d held. %d of %d tool(s) passed before the first fault & again after the last.'
          % (planted, caught, missed, controls, held, tools_sound, tools_run))
    print('What each run printed is in ' + kept + '.')
    sys.exit(0 if (missed == 0 and held == controls and tools_sound == tools_run and tools_run > 0) else 1)


main()
