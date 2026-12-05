import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { PageHeader } from "@/components/monitor";
import { MonitorSettings } from "@/components/monitor/settings";
import { TaskHistoryResults } from "@/components/monitor/task-history";
import AgentMonitor from "../AgentMonitor";
import MonitorKanbanView from "../MonitorKanbanView";
import { navigation } from "../navigation";
import { metrics } from "../sample-data";
import { taskHistory } from "../task-samples";

const sections = navigation.filter((item) => item.id !== "overview");

export function generateStaticParams() {
  return sections.map(({ id }) => ({ section: id }));
}

export async function generateMetadata({ params }: { params: Promise<{ section: string }> }): Promise<Metadata> {
  const { section } = await params;
  const item = sections.find(({ id }) => id === section);
  if (!item) notFound();
  return { title: `${item.label} | Creative Universe` };
}

export default async function MonitorSection({ params }: { params: Promise<{ section: string }> }) {
  const { section } = await params;
  const item = sections.find(({ id }) => id === section);
  if (!item) notFound();
  if (item.id === "monitor-agent") return <AgentMonitor title={item.label} subtitle="Monitor your agents and their current status." metrics={metrics} />;
  if (item.id === "kanban") return <MonitorKanbanView enableSampleDetails />;
  if (item.id === "task-history") return <>
    <PageHeader title={item.label} />
    <div className="mt-6 min-w-0"><TaskHistoryResults tasks={taskHistory} /></div>
  </>;
  if (item.id === "settings") return <>
    <PageHeader title={item.label} subtitle="Manage preferences for this monitoring app." />
    <MonitorSettings className="mt-6" connection={{ gatewayStatus: "Online", environment: "Local" }} about={{ environmentInformation: "Local environment" }} />
  </>;

  // Keep unfinished destinations navigable, without rendering placeholder content.
  return null;
}
