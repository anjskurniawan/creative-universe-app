import type { Metadata } from "next";
import { MetricCard, PageHeader } from "@/components/monitor";
import { AgentSection } from "@/components/monitor/overview";
import { RecentTasksSection } from "@/components/monitor/recent-tasks";
import { overviewAgents, overviewMetrics } from "./sample-data";
import { recentTasks } from "./task-samples";

export const metadata: Metadata = { title: "Overview | Creative Universe" };

export default function OverviewPage() {
  return <>
    <PageHeader title="Overview" subtitle="Monitor agent activity and task execution." />
    <dl aria-label="Ringkasan status agent" className="mt-6 flex flex-wrap gap-x-6 gap-y-3">
      {overviewMetrics.map(([label, value]) => <MetricCard key={label} label={label} value={value} />)}
    </dl>
    <div className="mt-[26px] min-w-0">
      <AgentSection title="Agents" teamCount={`${overviewAgents.length} team members`} agents={overviewAgents} />
    </div>
    <div className="mt-[26px] min-w-0"><RecentTasksSection tasks={recentTasks} historyHref="/admin/dashboard/agents/task-history" /></div>
  </>;
}
