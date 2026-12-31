-- Starter content. Run AFTER schema.sql and AFTER creating the admin user.
-- Content is deliberately seeded as published and uses the first active admin.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

INSERT INTO projects
(slug,title,category,summary,body_markdown,role_description,technology_stack,repository_url,cover_image,is_featured,sort_order,status,published_at,created_by)
SELECT
'robotic-waam',
'Robotic Wire Arc Additive Manufacturing',
'Robotic manufacturing',
'A robotic WAAM framework that translates G-code toolpaths into KUKA robot motion and integrates torch control with a custom substrate fixture.',
'# Robotic Wire Arc Additive Manufacturing

## Overview
Wire Arc Additive Manufacturing (WAAM) uses an electric arc and continuously fed wire to build metal components layer by layer. This project developed a robotic framework around a six-axis KUKA KR6 industrial robot and a MIG welding process.

## Engineering challenge
A conventional G-code toolpath cannot be executed directly by a KUKA controller. Motion commands, coordinate frames, process timing and auxiliary outputs must be translated into a robot program while respecting the robot work envelope and the welding process.

## My contribution
I developed the G-code transpilation workflow that converts cleaned toolpath commands into KUKA Robot Language (KRL). I also designed and fabricated the substrate holder, contributed torch-control integration and integrated temperature measurement into the framework.

## System integration
The framework brought together the robot, controller, welding process, workholding and software toolchain. The substrate holder was designed to locate the workpiece repeatably and provide a practical interface to the deposition cell.

## Outcome
The work established an end-to-end foundation for executing additive toolpaths with an industrial robot. Further process qualification, dimensional inspection and repeatability testing remain important steps before production use.

## Engineering takeaways
The project reinforced the importance of coordinate-frame management, safe robot motion, process synchronisation and clear separation between toolpath interpretation and hardware control.',
'G-code-to-KRL transpiler development, substrate-holder design and fabrication, torch-control integration and pyrometer integration.',
'KUKA KR6 · KRC4 · KRL · G-code · MIG/WAAM · Python',
'https://github.com/Wire-Arc-Additive-Manufacturing-WAAM/Transpiler',
'/waam/02-Welding-cell.webp',
1,1,'published',UTC_TIMESTAMP(),users.id
FROM users WHERE users.role='admin' AND users.is_active=1
ORDER BY users.id LIMIT 1;

INSERT INTO projects
(slug,title,category,summary,body_markdown,role_description,technology_stack,repository_url,demo_url,cover_image,is_featured,sort_order,status,published_at,created_by)
SELECT
'autonomous-mobile-robot',
'Autonomous Mobile Robot',
'Robotics and computer vision',
'A four-wheeled autonomous robot combining a simulated game-field environment, mapping and navigation with camera-based potato-leaf disease detection.',
'# Autonomous Mobile Robot

## Overview
This team project explored an autonomous mobile robot capable of navigating a defined environment and applying computer vision to agricultural imagery.

## Engineering challenge
Autonomous behaviour depends on several systems working together: a robot model, sensor data, localisation, mapping, navigation and perception. The software also needs a repeatable simulation environment for development and testing.

## My contribution
I integrated the camera pipeline for potato-leaf disease detection and classification, modelled the game field in Gazebo and contributed to mapping. I also supported the electrical circuit and mechanical chassis design as part of a four-person team.

## System integration
The work brought together ROS 2 nodes, simulation, sensor processing and a machine-learning inference pipeline. Keeping coordinate frames and message interfaces consistent was essential to integrating the individual subsystems.

## Outcome
The project provided practical experience with autonomous-robot software integration and the relationship between simulation, perception and navigation. Real-world performance still depends on additional validation under representative lighting, terrain and sensor conditions.

## Engineering takeaways
The central lesson was that robotics is an integration discipline: perception, localisation, planning, mechanical design and electronics must be tested as a complete system.',
'Camera integration for disease detection and classification, Gazebo game-field modelling, mapping support, and contributions to circuit and chassis design.',
'ROS 2 · Gazebo · SLAM · EKF · Python · PyTorch · Proteus · Autodesk Inventor',
'https://github.com/Guru5290/Mobile_ML_Robot',
'https://drive.google.com/file/d/1_1dMI11JYeT_sgrV9ImtC115Qal-oDeA/view',
'/amr/01-Game-field.webp',
1,2,'published',UTC_TIMESTAMP(),users.id
FROM users WHERE users.role='admin' AND users.is_active=1
ORDER BY users.id LIMIT 1;

INSERT INTO posts
(slug,title,excerpt,body_markdown,category,tags_json,cover_image,status,comments_enabled,published_at,author_id)
SELECT
'from-g-code-to-robot-motion',
'From G-code to Robot Motion: Building a KUKA WAAM Transpiler',
'What it takes to translate a Cartesian toolpath into a usable industrial-robot program for wire arc additive manufacturing.',
'# From G-code to Robot Motion: Building a KUKA WAAM Transpiler

A toolpath is only useful when the machine that executes it understands the commands. In a robotic Wire Arc Additive Manufacturing (WAAM) cell, this means translating a path created in a CNC-oriented workflow into motion and process instructions that an industrial robot controller can execute.

## Why transpilation is needed

G-code commonly describes motion using Cartesian coordinates, feed rates and modal commands. KUKA Robot Language (KRL) expresses robot motion through controller-specific instructions, point definitions, tool and base data, and auxiliary process logic.

The two languages therefore represent related manufacturing intent in different execution models. A reliable transpiler must interpret the source commands rather than simply replace one keyword with another.

## A practical translation pipeline

A useful workflow separates the problem into stages:

1. **Input normalisation.** Remove unsupported formatting, comments and inconsistent whitespace while preserving meaningful modal state.
2. **Parsing.** Read each command and identify motion type, coordinates, feed information and process events.
3. **State tracking.** Maintain the active coordinate assumptions and modal values so omitted parameters are interpreted consistently.
4. **Path validation.** Check that generated points are numeric, ordered and expressed in the intended frame.
5. **KRL generation.** Emit robot motion commands and the associated process-control sequence.
6. **Review and simulation.** Inspect the generated program and validate the path in a controlled environment before hardware execution.

## Coordinate frames matter

A robot's base frame, tool frame and workpiece frame are not interchangeable. The same numerical position can describe a different physical location when interpreted in another frame. Tool data, base data and the fixture's physical datum must therefore be established and verified as part of commissioning.

## Synchronising motion and the process

WAAM is not only a motion problem. The welding process must be coordinated with the robot path, including start and stop behaviour and any required pauses or thermal checks. Process outputs should have explicit states and safe defaults; they should not be activated simply because a file contains a movement command.

## Verification before production

Generated robot code should be checked for syntax, reachable positions, safe approach and retract moves, correct tool and base selection, and process timing. Simulation and dry-run procedures are essential, followed by supervised process trials and inspection of deposited material.

## What I learned

The most important design decision was to keep input cleaning, command interpretation and KRL generation as separate responsibilities. That separation makes the transpiler easier to test and makes it clearer where a malformed command or incorrect motion assumption originates.

A transpiler does not make a robot cell safe by itself. It is one part of a broader engineering system that also needs validated fixtures, process parameters, machine interlocks and operator procedures.',
'Robotics and manufacturing',
'["KUKA","KRL","G-code","WAAM","Manufacturing"]',
'/waam/03-Deposition.webp',
'published',1,UTC_TIMESTAMP(),users.id
FROM users WHERE users.role='admin' AND users.is_active=1
ORDER BY users.id LIMIT 1;

INSERT INTO posts
(slug,title,excerpt,body_markdown,category,tags_json,status,comments_enabled,published_at,author_id)
SELECT
'building-an-autonomous-mobile-robot',
'Building an Autonomous Mobile Robot: Connecting Simulation, Navigation and Vision',
'Lessons from integrating a ROS 2 robot model, Gazebo environment, mapping workflow and a camera-based agricultural vision pipeline.',
'# Building an Autonomous Mobile Robot: Connecting Simulation, Navigation and Vision

An autonomous mobile robot is a collection of cooperating subsystems. A camera model or navigation algorithm may work in isolation, but a useful robot depends on dependable interfaces between its mechanics, electronics, sensors and software.

## Start with a repeatable environment

A simulated environment gives the team a controlled place to test robot geometry, sensor placement and navigation behaviour. In this project, Gazebo was used to model the game field and support development before relying on repeated physical trials.

The simulation is only as useful as its assumptions. Wheel geometry, sensor pose, collision models and coordinate frames should be checked against the physical platform.

## Coordinate frames and mapping

ROS 2 systems commonly use a tree of coordinate frames to describe the relationship between the robot, its sensors and the surrounding map. Mapping and localisation depend on consistent transforms and correctly timestamped sensor data.

When data appears offset or unstable, the issue may be a frame definition, calibration or timing problem rather than the mapping algorithm itself.

## Bringing computer vision into the system

The project also included camera integration for potato-leaf disease detection and classification. A practical perception pipeline needs more than a model file: it needs repeatable image acquisition, preprocessing, inference, confidence handling and a defined output interface.

Lighting, camera distance, motion blur and the diversity of field conditions can all affect performance. A model that performs well on a curated dataset should not be assumed to generalise to every real-world image.

## Integrating the subsystems

The team worked across the robot chassis, electronics, simulation, mapping and vision pipeline. Clear ROS 2 topics and message definitions help keep those components independently testable.

A useful integration sequence is to validate the sensor stream first, then the transforms, then the perception or navigation component, and finally the combined behaviour.

## What I learned

Simulation accelerates development, but it does not replace physical validation. A complete autonomous system must be evaluated under realistic operating conditions, with attention to mechanical constraints, sensor reliability and failure behaviour.

The strongest engineering progress came from making each subsystem observable and testable before integrating it with the rest of the robot.',
'Robotics and computer vision',
'["ROS 2","Gazebo","SLAM","Computer Vision","Agriculture"]',
'/amr/02-Leaf-detection.webp',
'published',1,UTC_TIMESTAMP(),users.id
FROM users WHERE users.role='admin' AND users.is_active=1
ORDER BY users.id LIMIT 1;
