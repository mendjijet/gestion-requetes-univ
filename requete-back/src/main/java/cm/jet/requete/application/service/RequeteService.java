package cm.jet.requete.application.service;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */

import cm.jet.requete.application.dto.requete.*;
import cm.jet.requete.application.mapper.RequeteMapper;
import cm.jet.requete.domain.model.*;
import cm.jet.requete.domain.repository.*;
import cm.jet.requete.infrastructure.exception.*;
import lombok.RequiredArgsConstructor;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.time.LocalDateTime;
import java.util.List;

@Service
@RequiredArgsConstructor
public class RequeteService {

    private final RequeteRepository requeteRepo;
    private final EtudiantRepository etudiantRepo;
    private final TypeDocumentRepository typeDocRepo;
    private final StatutRequeteRepository statutRepo;
    private final AnneeAcademiqueRepository anneeRepo;
    private final FormationRepository formationRepo;
    private final FiliereRepository filiereRepo;
    private final NiveauRepository niveauRepo;
    private final SemestreRepository semestreRepo;
    private final RequeteMapper mapper;

    @Transactional
    public RequeteResponse creerRequete(Long etudiantId, RequeteCreateRequest req) {

        Etudiant etudiant = etudiantRepo.findById(etudiantId)
                .orElseThrow(() -> new ResourceNotFoundException("Étudiant introuvable : " + etudiantId));

        TypeDocument typeDoc = typeDocRepo.findById(req.getTypeDocumentId())
                .orElseThrow(() -> new ResourceNotFoundException("Type de document introuvable"));

        // Garde-fou 1 : type autorisé pour le niveau ?
        if (!typeDocRepo.existsByTypeDocumentIdAndNiveauId(typeDoc.getId(), req.getNiveauId())) {
            throw new BusinessException(
                    "Le type de document « " + typeDoc.getLibelle() + " » n'est pas autorisé pour ce niveau.");
        }

        // Garde-fou 2 : cohérence semestre
        if (Boolean.TRUE.equals(typeDoc.getBesoinSemestre()) && req.getSemestreId() == null) {
            throw new BusinessException("Le semestre est obligatoire pour ce type de document.");
        }
        if (!Boolean.TRUE.equals(typeDoc.getBesoinSemestre()) && req.getSemestreId() != null) {
            throw new BusinessException("Ce type de document n'est pas associé à un semestre.");
        }

        // Garde-fou 3 : quota (relevé par semestre)
        String quotaKey = null;
        if (Boolean.TRUE.equals(typeDoc.getBesoinSemestre())) {
            quotaKey = String.format("%d:%d:%d:%s",
                    etudiantId, req.getAnneeAcademiqueId(), req.getSemestreId(), typeDoc.getCode());
            if (requeteRepo.existsByQuotaKey(quotaKey)) {
                throw new BusinessException("Vous avez déjà une demande de relevé en cours pour ce semestre.");
            }
        }

        StatutRequete statutInitial = statutRepo.findByCode("SOUMISE")
                .orElseThrow(() -> new IllegalStateException("Statut SOUMISE manquant dans la base"));

        Requete requete = Requete.builder()
                .reference(genererReference())
                .etudiant(etudiant)
                .typeDocument(typeDoc)
                .statut(statutInitial)
                .anneeAcademique(anneeRepo.getReferenceById(req.getAnneeAcademiqueId()))
                .formation(formationRepo.getReferenceById(req.getFormationId()))
                .filiere(filiereRepo.getReferenceById(req.getFiliereId()))
                .niveau(niveauRepo.getReferenceById(req.getNiveauId()))
                .semestre(req.getSemestreId() != null
                        ? semestreRepo.getReferenceById(req.getSemestreId())
                        : null)
                .quotaKey(quotaKey)
                .motif(req.getMotif())
                .commentaireEtudiant(req.getCommentaireEtudiant())
                .build();

        requete = requeteRepo.save(requete);
        return mapper.toSummary(requete);
    }

    @Transactional(readOnly = true)
    public List<RequeteResponse> listerParEtudiant(Long etudiantId) {
        return requeteRepo.findByEtudiantIdOrderByDateSoumissionDesc(etudiantId)
                .stream().map(mapper::toSummary).toList();
    }

    private String genererReference() {
        int annee = LocalDateTime.now().getYear();
        long count = requeteRepo.count() + 1;
        return String.format("REQ-%d-%06d", annee, count);
    }

}