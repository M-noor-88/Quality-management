import { Link } from '@inertiajs/react';
import { CircleCheckBig } from 'lucide-react';

import type { PlatformQueueItem } from '@/types';

/**
 * What needs a human today, at the top of the Console — the first thing read, before any metric.
 *
 * This replaced a five-tile "Quick actions" launcher that linked to the same five destinations the
 * sidebar already carries. The information is similar; the framing is not. `5` under a Leads icon
 * is a fact. "5 new enquiries — awaiting follow-up" is a job, and it links to the rows behind it.
 *
 * Every entry is a real count of real records, and the server drops any that is zero — so an empty
 * queue is not an empty state, it is the all-clear, and it is worth saying out loud. A console that
 * looks identical on a good day and a bad one has stopped being read.
 */
export function PlatformWorkQueue({ items }: { items: PlatformQueueItem[] }) {
    if (items.length === 0) {
        return (
            <div className="queue-clear">
                <CircleCheckBig aria-hidden />
                <span>
                    Nothing needs attention — every client is active, staffed and clear of overdue
                    work.
                </span>
            </div>
        );
    }

    return (
        <div className="queue">
            {items.map((item) => (
                <Link className={`queue-item ${item.tone}`} href={item.href} key={item.key}>
                    <span className="qn">{item.count}</span>
                    <span className="qbody">
                        <span className="ql">{item.label}</span>
                        <span className="qd">{item.detail}</span>
                    </span>
                </Link>
            ))}
        </div>
    );
}
