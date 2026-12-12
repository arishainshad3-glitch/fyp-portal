<?php
declare(strict_types=1);

function grade_for(float $total): string
{
    if ($total >= 85) {
        return 'A';
    }
    if ($total >= 75) {
        return 'B';
    }
    if ($total >= 65) {
        return 'C';
    }
    if ($total >= 50) {
        return 'D';
    }
    return 'F';
}

// Weighted result for a group's final evaluation, using the weights stored on its batch.
function result_summary(PDO $pdo, int $groupId): array
{
    $none = ['ready' => false, 'missing' => [], 'total' => 0.0, 'grade' => ''];

    $stmt = $pdo->prepare(
        'SELECT g.supervisor_id, b.weight_supervisor, b.weight_committee, b.weight_examiner
         FROM project_groups g
         JOIN batches b ON b.id = g.batch_id
         WHERE g.id = ?'
    );
    $stmt->execute([$groupId]);
    $info = $stmt->fetch();
    if (!$info) {
        $none['missing'][] = 'Group not found.';
        return $none;
    }

    $stmt = $pdo->prepare('SELECT id FROM evaluations WHERE group_id = ? AND stage = ?');
    $stmt->execute([$groupId, 'final']);
    $evaluationId = $stmt->fetchColumn();
    if ($evaluationId === false) {
        $none['missing'][] = 'No final evaluation is scheduled.';
        return $none;
    }

    $stmt = $pdo->prepare(
        'SELECT u.id, u.name, u.role
         FROM evaluation_panel p
         JOIN users u ON u.id = p.evaluator_id
         WHERE p.evaluation_id = ?'
    );
    $stmt->execute([$evaluationId]);
    $panel = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT evaluator_id, evaluator_role, score FROM marks WHERE evaluation_id = ?');
    $stmt->execute([$evaluationId]);
    $marks = [];
    foreach ($stmt->fetchAll() as $row) {
        $marks[(int) $row['evaluator_id']] = $row;
    }

    $missing = [];
    $supervisorScore = null;
    $committeeScores = [];
    $examinerScores = [];

    $supervisorId = $info['supervisor_id'] === null ? 0 : (int) $info['supervisor_id'];
    if ($supervisorId === 0) {
        $missing[] = 'No supervisor is allocated.';
    } elseif (!isset($marks[$supervisorId]) || $marks[$supervisorId]['evaluator_role'] !== 'supervisor') {
        $missing[] = 'The supervisor has not entered a mark.';
    } else {
        $supervisorScore = (float) $marks[$supervisorId]['score'];
    }

    $committeeMembers = 0;
    $examinerMembers = 0;
    foreach ($panel as $member) {
        $isCommittee = $member['role'] === 'committee';
        if ($isCommittee) {
            $committeeMembers++;
        } else {
            $examinerMembers++;
        }

        $memberId = (int) $member['id'];
        if (!isset($marks[$memberId])) {
            $missing[] = 'No mark from ' . $member['name'] . '.';
        } elseif ($isCommittee) {
            $committeeScores[] = (float) $marks[$memberId]['score'];
        } else {
            $examinerScores[] = (float) $marks[$memberId]['score'];
        }
    }
    if ($committeeMembers === 0) {
        $missing[] = 'The panel has no committee member.';
    }
    if ($examinerMembers === 0) {
        $missing[] = 'The panel has no external examiner.';
    }

    if ($missing) {
        $none['missing'] = $missing;
        return $none;
    }

    $committeeAvg = array_sum($committeeScores) / count($committeeScores);
    $examinerAvg = array_sum($examinerScores) / count($examinerScores);

    $total = (
        $supervisorScore * (int) $info['weight_supervisor']
        + $committeeAvg * (int) $info['weight_committee']
        + $examinerAvg * (int) $info['weight_examiner']
    ) / 100;
    $total = round($total, 2);

    return ['ready' => true, 'missing' => [], 'total' => $total, 'grade' => grade_for($total)];
}