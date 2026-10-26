<?php

/**
 * NAVTTC HQ organogram reference tree — built from {@see App\Support\NavttcHqHierarchy}.
 *
 * Nodes use department labels as `name` (ED / DG / Dir / DD / AD) for the
 * Organization module; stable `id` keys are written only on the org_units mirror.
 *
 * @return array<string, mixed>
 */
return \App\Support\NavttcHqHierarchy::buildOrgTreeSeed();
