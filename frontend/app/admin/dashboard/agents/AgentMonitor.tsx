"use client";

import { useState } from "react";
import { MetricCard, PageHeader } from "@/components/monitor";
import { AgentFilterToolbar, AgentGroupsSection, AgentRosterHeader, AgentRosterTable } from "@/components/monitor/agents-roster";
import { AgentDetailDrawer } from "@/components/monitor/drawers";
import type { AgentRosterEntry } from "@/components/monitor/types";
import { MonitorFeedbackView } from "./MonitorFeedbackView";
import { activities, agents, connections, roles } from "./sample-data";

export default function AgentMonitor({ title, subtitle, metrics }: { title: string; subtitle: string; metrics: readonly (readonly [string, string | number])[] }) {
  const [query, setQuery] = useState("");
  const [role, setRole] = useState("");
  const [connection, setConnection] = useState("");
  const [activity, setActivity] = useState("");
  const [selectedAgent, setSelectedAgent] = useState<AgentRosterEntry | null>(null);
  const search = query.trim().toLowerCase();
  const visibleAgents = agents.filter((agent) =>
    (agent.name.toLowerCase().includes(search) || agent.id.includes(search)) &&
    (!role || agent.role === role) && (!connection || agent.connection === connection) &&
    (!activity || agent.activity === activity),
  );
  const filtered = Boolean(search || role || connection || activity);

  function resetFilters() {
    setQuery(""); setRole(""); setConnection(""); setActivity("");
  }

  return (
    <>
      <PageHeader title={title} subtitle={subtitle} />

      <dl aria-label="Ringkasan status agent" className="mt-6 flex flex-wrap gap-x-6 gap-y-3">
        {metrics.map(([label, value]) => (
          <MetricCard key={label} label={label} value={value} />
        ))}
      </dl>

      <section aria-labelledby="roster-heading" className="mt-[26px] flex flex-col gap-3">
        <AgentRosterHeader
          headingId="roster-heading"
          countText={filtered ? `${visibleAgents.length} of ${agents.length} agents` : `${agents.length} agents in Creative Universe`}
          toolbar={
            <AgentFilterToolbar
              search={{ query, onChange: setQuery }}
              role={{ label: "Peran", allLabel: "All roles", options: roles, value: role, onChange: setRole }}
              connection={{ label: "Koneksi", allLabel: "All connections", options: connections, value: connection, onChange: setConnection }}
              activity={{ label: "Aktivitas", allLabel: "All activities", options: activities, value: activity, onChange: setActivity }}
            />
          }
        />
        <MonitorFeedbackView>
          <AgentRosterTable agents={visibleAgents} onReset={resetFilters} onAgentSelect={setSelectedAgent} />
        </MonitorFeedbackView>
      </section>

      <AgentGroupsSection className="mt-6" groups={[
        { id: "default", name: "Default Agent", members: "Default Agent" },
        { id: "creative-universe", name: "CREACODE Team", members: agents.map(agent => `${agent.name} (${agent.role})`).join(" · ") },
      ]} />
      <AgentDetailDrawer open={selectedAgent !== null} title={selectedAgent?.name} agent={selectedAgent ?? undefined} onClose={() => setSelectedAgent(null)} />
    </>
  );
}
