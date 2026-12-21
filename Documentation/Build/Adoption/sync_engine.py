#!/usr/bin/env python3
# HRProtect v1.0.0. Brings an HRProtect tree from one release of the HRProprietary Engine to a later one, for the files the Engine distributes
# that HRProtect keeps as the Engine's: the kernel, the Engine, its documents, its tools & the three pipelines the contract accepts.
#   python3 -I -B Documentation/Build/Adoption/sync_engine.py OLD_ENGINE NEW_ENGINE BASE_TREE OUT_TREE
# OLD_ENGINE is the Engine's own tree the base was brought to, NEW_ENGINE the one to bring it to. All three are read & never changed.
# OUT_TREE is a copy of BASE_TREE that this rewrites in place. It prints what it did to each file & touches nothing it does not print.
# A file of the kernel's or the Engine's carries the lineage mark r on its stamp, on the version it declares & on each pin it holds.
# This first proves the marking: the old Engine's file, marked, must be the base's file. A file where that fails is left alone & named,
# & so is any other file the base holds differently from the old Engine, because that difference is HRProtect's & is brought forward by hand.
import os
import re
import shutil
import sys

sys.dont_write_bytecode = True
MARKED = ('Resources/Kernel/', 'Resources/Engine/')
PIPELINES = ('ClamAV', 'Quarantine', 'ScanCore')
LEFT_OUT = re.compile(r'^(Documentation/ENGINE_RECONCILIATION_(?!HRPROTECT)\w+\.txt|Documentation/Logos/(?!HRProprietary|HRProtect)\w+\.png'
                      r'|Documentation/SECURITY\.(md|txt)|Example/.*|README\.txt|README\.md|\.github/.*|LICENSE)$')
STAMP = re.compile(rb"^((?:// /|# /) v[0-9]+(?:\.[0-9]+)+)(\.)$", re.M)
DECLARED = re.compile(rb"^(\$\w*Version\s*=\s*'v[0-9]+(?:\.[0-9]+)+)(';)", re.M)
PIN = re.compile(rb"('[A-Za-z]+\.php' => 'v[0-9]+(?:\.[0-9]+)+)(')")


def mark(data):
    # The stamp is the first such line, in the file's header. A later line of that shape is a comment saying when a thing changed.
    data = STAMP.sub(rb'\1r\2', data, count=1)
    data = DECLARED.sub(rb'\1r\2', data)
    return PIN.sub(rb'\1r\2', data)


def files_below(root):
    found = []
    for base, dirs, files in os.walk(root):
        for name in files:
            found.append(os.path.relpath(os.path.join(base, name), root))
    return sorted(found)


def read(root, path):
    full = os.path.join(root, path)
    return open(full, 'rb').read() if os.path.isfile(full) else None


def kept(path):
    if LEFT_OUT.match(path):
        return False
    if path.startswith('Resources/Pipelines/'):
        return path.split('/')[2] in PIPELINES
    return path.startswith(('Resources/Kernel/', 'Resources/Engine/', 'Documentation/'))


def main():
    if len(sys.argv) != 5:
        print('Usage: python3 -I -B Documentation/Build/Adoption/sync_engine.py OLD_ENGINE NEW_ENGINE BASE_TREE OUT_TREE')
        return 2
    old, new, base, out = [os.path.abspath(p) for p in sys.argv[1:5]]
    # From v1.0.0 each tree is looked at before a file is written. Until then a folder that was not a copy of the base ended this partway, with a file it could not write.
    for name, path, marker in (('OLD_ENGINE', old, 'Resources/Kernel/kernel.php'), ('NEW_ENGINE', new, 'Resources/Kernel/kernel.php'),
                               ('BASE_TREE', base, 'protectCore.php'), ('OUT_TREE', out, 'protectCore.php')):
        if not os.path.isfile(os.path.join(path, marker)):
            print('STOPPED. %s is %s, which holds no %s. Nothing was written.' % (name, path, marker))
            return 4
    if os.path.samefile(out, base):
        print('STOPPED. OUT_TREE is a copy of BASE_TREE that this writes in, & the two named are one folder. Nothing was written.')
        return 4
    unlike = [path for path in sorted(set(files_below(base)) | set(files_below(out))) if read(base, path) != read(out, path)]
    if unlike:
        print('STOPPED. OUT_TREE is not a copy of BASE_TREE, in %s & %d more. Nothing was written.' % (unlike[0], len(unlike) - 1))
        return 4
    counts = {'same': 0, 'written': 0, 'added': 0, 'by hand': 0, 'gone': 0}
    by_hand = []
    for path in [p for p in files_below(new) if kept(p)]:
        was, now, mine = read(old, path), read(new, path), read(base, path)
        marked = path.startswith(MARKED)
        expect = (mark(was) if marked else was) if was is not None else None
        want = mark(now) if marked else now
        if was is None and mine is None:
            os.makedirs(os.path.dirname(os.path.join(out, path)), exist_ok=True)
            open(os.path.join(out, path), 'wb').write(want)
            shutil.copymode(os.path.join(new, path), os.path.join(out, path))
            counts['added'] += 1
            print('ADDED     %s' % path)
        elif mine is None or mine != expect:
            counts['by hand'] += 1
            by_hand.append((path, 'changed in the Engine' if was != now else 'the same in both Engines'))
        elif was == now:
            counts['same'] += 1
        else:
            open(os.path.join(out, path), 'wb').write(want)
            counts['written'] += 1
            print('WRITTEN   %s%s' % (path, '  (marked r)' if marked else ''))
    for path in [p for p in files_below(old) if kept(p) and read(new, p) is None]:
        counts['gone'] += 1
        print('GONE FROM THE ENGINE, LEFT IN THE TREE  %s' % path)
    for path, state in by_hand:
        print('BY HAND   %-62s %s' % (path, state))
    print(', '.join('%d %s' % (counts[k], k) for k in counts))
    return 0


if __name__ == '__main__':
    sys.exit(main())
