-- Fully remove VM Plans: drop FK from vm_instances, then drop plans table.
ALTER TABLE `aegisone_vm_instances`
    DROP FOREIGN KEY IF EXISTS `aegisone_vm_instances_plan_id_foreign`;

DROP TABLE IF EXISTS `aegisone_vm_plans`;
