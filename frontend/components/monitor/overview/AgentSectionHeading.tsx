import styles from "./AgentSection.module.css";

export function AgentSectionHeading({ title, teamCount }: { title: string; teamCount?: string }) {
  return <header className={styles.heading}><h2>{title}</h2>{teamCount && <p>{teamCount}</p>}</header>;
}