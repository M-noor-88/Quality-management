import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { TaskPriorityBadge } from '@/Components/tasks/TaskPriorityBadge';
import { TaskStatusBadge } from '@/Components/tasks/TaskStatusBadge';
import type { TaskPriority, TaskStatus } from '@/types';

describe('TaskStatusBadge', () => {
    it.each<[TaskStatus, string]>([
        ['pending', 'Pending'],
        ['in_progress', 'In Progress'],
        ['done', 'Done'],
    ])('labels %s status', (status, label) => {
        render(<TaskStatusBadge status={status} />);
        expect(screen.getByText(label)).toBeInTheDocument();
    });
});

describe('TaskPriorityBadge', () => {
    it.each<[TaskPriority, string]>([
        ['low', 'Low'],
        ['medium', 'Medium'],
        ['high', 'High'],
    ])('labels %s priority', (priority, label) => {
        render(<TaskPriorityBadge priority={priority} />);
        expect(screen.getByText(label)).toBeInTheDocument();
    });
});
